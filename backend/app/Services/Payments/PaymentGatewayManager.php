<?php

namespace App\Services\Payments;

use App\Exceptions\DomainException;

class PaymentGatewayManager
{
    public function driver(?string $name = null): PaymentGatewayInterface
    {
        $driver = $name ?: (string) config('payments.default', 'sandbox');

        return match ($driver) {
            'sandbox' => app(SandboxPaymentGateway::class),
            default => throw new DomainException(
                message: "Unsupported payment gateway driver [{$driver}].",
                errorCode: 'UNSUPPORTED_PAYMENT_DRIVER',
                statusCode: 422,
            ),
        };
    }
}
