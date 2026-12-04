<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentTransactionResource;
use App\Models\PaymentTransaction;
use App\Services\Payment\PaymentService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments
    ) {}

    public function initiate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'payment_id' => ['required', 'integer', 'exists:payment_transactions,id'],
        ]);

        $payment = PaymentTransaction::query()->findOrFail($data['payment_id']);
        $frontend = rtrim((string) config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/');

        $result = $this->payments->initiate($payment, $request->user(), [
            'frontend_base' => $frontend,
        ]);

        return ApiResponse::success([
            'payment' => new PaymentTransactionResource($result['payment']->fresh(['package', 'purchase'])),
            'initiation' => $result['initiation'],
        ], 'Payment initiated.');
    }

    public function status(Request $request, PaymentTransaction $payment): JsonResponse
    {
        if ((int) $payment->user_id !== (int) $request->user()->id) {
            throw new AccessDeniedHttpException('This payment does not belong to you.');
        }

        return ApiResponse::success(
            new PaymentTransactionResource($payment->load(['package', 'purchase']))
        );
    }

    public function confirm(Request $request, PaymentTransaction $payment): JsonResponse
    {
        $action = $request->input('action', 'confirm');
        if (! in_array($action, ['confirm', 'cancel'], true)) {
            $action = 'confirm';
        }

        $payment = $this->payments->confirmManual($payment, $request->user(), $action);

        return ApiResponse::success(
            new PaymentTransactionResource($payment->load(['package', 'purchase'])),
            $payment->isSuccessful() ? 'Payment confirmed.' : 'Payment not completed.'
        );
    }

    public function history(Request $request): JsonResponse
    {
        $items = PaymentTransaction::query()
            ->with(['package:id,name,slug', 'purchase'])
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->limit(50)
            ->get();

        return ApiResponse::success(PaymentTransactionResource::collection($items));
    }

    public function webhook(Request $request, string $gateway): JsonResponse
    {
        $allowed = array_keys(config('payments.gateways', []));
        if (! in_array($gateway, $allowed, true)) {
            return ApiResponse::error('Unsupported payment gateway.', 404);
        }

        $payment = $this->payments->handleWebhook(
            $gateway,
            $request->all(),
            $request->ip()
        );

        return ApiResponse::success([
            'reference' => $payment->reference,
            'status' => $payment->status,
        ], 'Webhook processed.');
    }
}
