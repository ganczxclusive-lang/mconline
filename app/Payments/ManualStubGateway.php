<?php
declare(strict_types=1);

namespace App\Payments;

final class ManualStubGateway implements PaymentGatewayInterface
{
    public function getName(): string
    {
        return 'manual_stub';
    }

    public function isOnlineEnabled(): bool
    {
        return false;
    }

    public function createPayment(int $paymentId, float $amount, string $currency, string $description): string
    {
        return '/premium?pending=' . $paymentId;
    }

    /**
     * Manual stub gateway never activates orders from external webhook requests.
     */
    public function handleWebhook(array $requestData, array $headers): ?int
    {
        return null;
    }
}
