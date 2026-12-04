<?php

namespace App\Services\Payment;

use App\Models\Package;
use App\Models\PackagePurchase;
use App\Models\PaymentLog;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly PackageAccessService $access,
        private readonly AuditService $auditService
    ) {}

    /**
     * Create pending purchase + payment for a package.
     *
     * @return array{purchase: PackagePurchase, payment: PaymentTransaction}
     */
    public function createPurchaseIntent(User $user, Package $package, ?string $gateway = null): array
    {
        if (! $user->isActive()) {
            throw new AccessDeniedHttpException('Account is not active.');
        }

        if (! $package->isActive()) {
            throw ValidationException::withMessages([
                'package' => ['This package is not available for purchase.'],
            ]);
        }

        $active = $this->access->activePurchaseForPackage($user, $package);
        if ($active) {
            throw ValidationException::withMessages([
                'package' => ['You already have an active purchase for this package.'],
                'purchase_id' => [$active->id],
            ]);
        }

        $gatewayName = $gateway ?: $this->gateways->defaultDriver();
        $amount = $package->payableAmount();

        return DB::transaction(function () use ($user, $package, $gatewayName, $amount) {
            $payment = PaymentTransaction::query()->create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'reference' => $this->uniqueReference(),
                'amount' => $amount,
                'currency' => config('payments.currency', 'BDT'),
                'gateway' => $gatewayName,
                'status' => 'pending',
            ]);

            $purchase = PackagePurchase::query()->create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'payment_transaction_id' => $payment->id,
                'status' => 'pending',
                'meta' => [
                    'amount' => $amount,
                    'gateway' => $gatewayName,
                ],
            ]);

            $this->log($payment, 'purchase_intent_created', 'system', [
                'package_id' => $package->id,
                'purchase_id' => $purchase->id,
                'amount' => $amount,
            ]);

            return compact('purchase', 'payment');
        });
    }

    /**
     * @return array{payment: PaymentTransaction, initiation: array<string, mixed>}
     */
    public function initiate(PaymentTransaction $payment, User $user, array $context = []): array
    {
        $this->assertPaymentOwner($payment, $user);

        if ($payment->isSuccessful()) {
            throw ValidationException::withMessages([
                'payment' => ['Payment is already completed.'],
            ]);
        }

        if (in_array($payment->status, ['failed', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'payment' => ['This payment can no longer be initiated.'],
            ]);
        }

        $gateway = $this->gateways->driver($payment->gateway);
        $initiation = $gateway->initiate($payment, $context);

        $payment->update([
            'status' => 'initiated',
            'meta' => array_merge($payment->meta ?? [], [
                'initiation' => $initiation,
            ]),
        ]);

        $this->log($payment, 'initiated', 'request', $initiation);

        return compact('payment', 'initiation');
    }

    /**
     * Server-side confirm for manual gateway (never trust client "paid" alone).
     */
    public function confirmManual(PaymentTransaction $payment, User $user, string $action = 'confirm'): PaymentTransaction
    {
        $this->assertPaymentOwner($payment, $user);

        if ($payment->gateway !== 'manual') {
            throw ValidationException::withMessages([
                'payment' => ['Only manual payments can be confirmed this way.'],
            ]);
        }

        return $this->finalizeFromGateway($payment, ['action' => $action]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(string $gatewayName, array $payload, ?string $ip = null): PaymentTransaction
    {
        return DB::transaction(function () use ($gatewayName, $payload, $ip) {
            $gateway = $this->gateways->driver($gatewayName);
            $result = $gateway->handleIpn($payload);

            $reference = $result['reference'] ?? ($payload['reference'] ?? null);
            if (! $reference) {
                throw ValidationException::withMessages([
                    'reference' => ['Missing payment reference.'],
                ]);
            }

            /** @var PaymentTransaction $payment */
            $payment = PaymentTransaction::query()->where('reference', $reference)->lockForUpdate()->firstOrFail();

            $this->log($payment, 'webhook_received', 'webhook', array_merge($payload, ['gateway_result' => $result]), $ip);

            if ($payment->isSuccessful()) {
                return $payment->load(['purchase', 'package']); // idempotent
            }

            if (! ($result['success'] ?? false)) {
                if (($payload['status'] ?? null) === 'cancelled' || ($payload['status'] ?? null) === 'failed') {
                    $payment->update(['status' => 'failed']);
                    $payment->purchase?->update(['status' => 'cancelled']);
                }

                return $payment->fresh(['purchase', 'package']);
            }

            return $this->markPaid($payment, $result['gateway_transaction_id'] ?? null, $payload);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function finalizeFromGateway(PaymentTransaction $payment, array $payload): PaymentTransaction
    {
        return DB::transaction(function () use ($payment, $payload) {
            $payment = PaymentTransaction::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->isSuccessful()) {
                return $payment->load(['purchase', 'package']);
            }

            $gateway = $this->gateways->driver($payment->gateway);
            $result = $gateway->verify($payment, $payload);
            $this->log($payment, 'verify', 'response', $result);

            if (! ($result['success'] ?? false)) {
                $status = ($payload['action'] ?? null) === 'cancel' ? 'cancelled' : 'failed';
                $payment->update(['status' => $status]);
                $payment->purchase?->update(['status' => 'cancelled']);

                return $payment->fresh(['purchase', 'package']);
            }

            return $this->markPaid($payment, $result['gateway_transaction_id'] ?? null, $result);
        });
    }

    /**
     * @param  array<string, mixed>|null  $raw
     */
    private function markPaid(PaymentTransaction $payment, ?string $gatewayTxnId, ?array $raw = null): PaymentTransaction
    {
        if ($payment->isSuccessful()) {
            return $payment->load(['purchase', 'package']);
        }

        $payment->update([
            'status' => 'success',
            'gateway_transaction_id' => $gatewayTxnId,
            'paid_at' => now(),
            'meta' => array_merge($payment->meta ?? [], [
                'verified' => $raw,
            ]),
        ]);

        $package = $payment->package()->first();
        $starts = now();
        $ends = $package?->duration_days
            ? $starts->copy()->addDays((int) $package->duration_days)
            : null;

        $purchase = $payment->purchase;
        if ($purchase) {
            $purchase->update([
                'status' => 'active',
                'starts_at' => $starts,
                'ends_at' => $ends,
            ]);
        } else {
            $purchase = PackagePurchase::query()->create([
                'user_id' => $payment->user_id,
                'package_id' => $payment->package_id,
                'payment_transaction_id' => $payment->id,
                'status' => 'active',
                'starts_at' => $starts,
                'ends_at' => $ends,
            ]);
        }

        $this->log($payment, 'marked_paid', 'system', [
            'purchase_id' => $purchase->id,
            'starts_at' => $starts->toISOString(),
            'ends_at' => $ends?->toISOString(),
        ]);

        $this->auditService->log('payment.success', $payment, null, [
            'package_id' => $payment->package_id,
            'amount' => $payment->amount,
            'reference' => $payment->reference,
        ]);

        return $payment->fresh(['purchase', 'package']);
    }

    private function uniqueReference(): string
    {
        do {
            $ref = 'SA'.now()->format('ymd').Str::upper(Str::random(10));
        } while (PaymentTransaction::query()->where('reference', $ref)->exists());

        return $ref;
    }

    private function assertPaymentOwner(PaymentTransaction $payment, User $user): void
    {
        if ((int) $payment->user_id !== (int) $user->id) {
            throw new AccessDeniedHttpException('This payment does not belong to you.');
        }
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function log(
        PaymentTransaction $payment,
        string $event,
        string $direction,
        ?array $payload = null,
        ?string $ip = null
    ): void {
        PaymentLog::query()->create([
            'payment_transaction_id' => $payment->id,
            'event' => $event,
            'direction' => $direction,
            'payload' => $payload,
            'ip' => $ip,
        ]);
    }
}
