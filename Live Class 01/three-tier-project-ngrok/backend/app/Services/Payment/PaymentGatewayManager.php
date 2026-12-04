<?php

namespace App\Services\Payment;

use App\Services\Payment\Contracts\PaymentGateway;
use App\Services\Payment\Gateways\ManualGateway;
use App\Services\Payment\Gateways\StubGateway;
use InvalidArgumentException;

class PaymentGatewayManager
{
    public function defaultDriver(): string
    {
        return (string) config('payments.default_gateway', 'manual');
    }

    public function driver(?string $name = null): PaymentGateway
    {
        $name = $name ?: $this->defaultDriver();
        $config = (array) config("payments.gateways.{$name}", []);

        return match ($name) {
            'manual' => new ManualGateway($config),
            'sslcommerz', 'bkash', 'nagad' => new StubGateway($name, $config),
            default => throw new InvalidArgumentException("Unsupported payment gateway [{$name}]."),
        };
    }
}
