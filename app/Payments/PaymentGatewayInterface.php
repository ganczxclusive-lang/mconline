<?php
declare(strict_types=1);

namespace App\Payments;

interface PaymentGatewayInterface
{
    public function getName(): string;

    public function isOnlineEnabled(): bool;

    /**
     * Create a checkout order and return the redirect URL.
     */
    public function createPayment(int $paymentId, float $amount, string $currency, string $description): string;

    /**
     * Verify webhook signature/payload and return the verified internal payment ID, or null.
     *
     * @param array<string, mixed> $requestData
     * @param array<string, string> $headers
     */
    public function handleWebhook(array $requestData, array $headers): ?int;
}
