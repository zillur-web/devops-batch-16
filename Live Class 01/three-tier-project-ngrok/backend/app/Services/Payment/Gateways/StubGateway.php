<?php

namespace App\Services\Payment\Gateways;

use App\Models\PaymentTransaction;
use App\Services\Payment\Contracts\PaymentGateway;
use RuntimeException;

/**
 * Placeholder for SSLCommerz / bKash / Nagad until credentials are configured.
 */
class StubGateway implements PaymentGateway
{
    public function __construct(
        private readonly string $driver,
        private readonly array $config = []
    ) {}

    public function name(): string
    {
        return $this->driver;
    }

    public function initiate(PaymentTransaction $payment, array $context = []): array
    {
        if (! ($this->config['enabled'] ?? false)) {
            throw new RuntimeException(ucfirst($this->driver).' gateway is not enabled.');
        }

        throw new RuntimeException(ucfirst($this->driver).' initiate() is not configured yet. Use the manual gateway in local/dev.');
    }

    public function verify(PaymentTransaction $payment, array $payload = []): array
    {
        return [
            'success' => false,
            'message' => ucfirst($this->driver).' verify is not configured yet.',
            'raw' => $payload,
        ];
    }

    public function handleIpn(array $payload): array
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');
        $provided = (string) ($payload['secret'] ?? $payload['signature'] ?? '');
        if ($secret !== '' && ($provided === '' || ! hash_equals($secret, $provided))) {
            return ['success' => false, 'message' => 'Invalid webhook signature.'];
        }

        return [
            'success' => false,
            'message' => ucfirst($this->driver).' IPN handler is stubbed — wire real verification before production.',
            'reference' => $payload['reference'] ?? null,
        ];
    }
}
