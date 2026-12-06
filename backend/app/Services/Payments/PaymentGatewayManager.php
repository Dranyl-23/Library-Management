<?php

namespace App\Services\Payments;

use App\Exceptions\DomainException;

class PaymentGatewayManager
{
    public function driver(?string $name = null): PaymentGatewayInterface
    {
        $driver = $name ?: (string) config('payments.default', 'sandbox');

        if ($driver === 'sandbox' && ! app()->environment(['local', 'testing'])) {
            throw new DomainException(
                message: 'The sandbox payment driver is disabled outside local and testing environments.',
                errorCode: 'SANDBOX_DISABLED_IN_ENVIRONMENT',
                statusCode: 403,
            );
        }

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
