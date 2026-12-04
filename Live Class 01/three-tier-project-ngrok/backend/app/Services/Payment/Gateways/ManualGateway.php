<?php

namespace App\Services\Payment\Gateways;

use App\Models\PaymentTransaction;
use App\Services\Payment\Contracts\PaymentGateway;

/**
 * Local/dev gateway: payment is confirmed via authenticated confirm endpoint or signed webhook.
 */
class ManualGateway implements PaymentGateway
{
    public function __construct(
        private readonly array $config = []
    ) {}

    public function name(): string
    {
        return 'manual';
    }

    public function initiate(PaymentTransaction $payment, array $context = []): array
    {
        $frontend = rtrim((string) ($context['frontend_base'] ?? config('app.frontend_url', 'http://localhost:3000')), '/');

        return [
            'redirect_url' => $frontend.'/payments/'.$payment->id.'/confirm',
            'instructions' => 'Use the StudyAid manual checkout to confirm this payment (dev/sandbox).',
            'meta' => [
                'mode' => 'manual',
                'reference' => $payment->reference,
            ],
        ];
    }

    public function verify(PaymentTransaction $payment, array $payload = []): array
    {
        // Manual confirm is server-side (auth + ownership) — treat explicit confirm flag as verified.
        if (($payload['action'] ?? null) === 'confirm') {
            return [
                'success' => true,
                'gateway_transaction_id' => 'MANUAL-'.$payment->reference,
                'message' => 'Manual payment confirmed.',
                'raw' => $payload,
            ];
        }

        if (($payload['action'] ?? null) === 'cancel') {
            return [
                'success' => false,
                'message' => 'Manual payment cancelled.',
                'raw' => $payload,
            ];
        }

        return [
            'success' => false,
            'message' => 'Manual payment not confirmed.',
            'raw' => $payload,
        ];
    }

    public function handleIpn(array $payload): array
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');
        $provided = (string) ($payload['secret'] ?? '');
        if ($secret === '' || ! hash_equals($secret, $provided)) {
            return ['success' => false, 'message' => 'Invalid webhook secret.'];
        }

        $status = (string) ($payload['status'] ?? '');
        $reference = $payload['reference'] ?? null;

        return [
            'success' => $status === 'success',
            'reference' => $reference,
            'gateway_transaction_id' => $payload['gateway_transaction_id'] ?? ('MANUAL-IPN-'.$reference),
            'message' => $status === 'success' ? 'IPN success.' : 'IPN not successful.',
        ];
    }
}
