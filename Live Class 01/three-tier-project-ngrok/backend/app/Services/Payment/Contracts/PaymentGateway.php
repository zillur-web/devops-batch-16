<?php

namespace App\Services\Payment\Contracts;

use App\Models\PaymentTransaction;

interface PaymentGateway
{
    public function name(): string;

    /**
     * @return array{redirect_url?: string|null, instructions?: string|null, meta?: array<string, mixed>}
     */
    public function initiate(PaymentTransaction $payment, array $context = []): array;

    /**
     * Verify a client/gateway callback payload. Must not trust client status alone.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, gateway_transaction_id?: string|null, message?: string, raw?: array<string, mixed>}
     */
    public function verify(PaymentTransaction $payment, array $payload = []): array;

    /**
     * Handle async IPN/webhook. Return verified outcome.
     *
     * @param  array<string, mixed>  $payload
     * @return array{success: bool, reference?: string|null, gateway_transaction_id?: string|null, message?: string}
     */
    public function handleIpn(array $payload): array;
}
