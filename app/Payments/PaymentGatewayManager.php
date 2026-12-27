<?php
declare(strict_types=1);

namespace App\Payments;

final class PaymentGatewayManager
{
    /** @var array<string, PaymentGatewayInterface> */
    private array $gateways = [];

    public function __construct()
    {
        $this->register(new ManualStubGateway());
    }

    public function register(PaymentGatewayInterface $gateway): void
    {
        $this->gateways[strtolower($gateway->getName())] = $gateway;
    }

    public function get(string $name): ?PaymentGatewayInterface
    {
        return $this->gateways[strtolower(trim($name))] ?? null;
    }

    public function active(): PaymentGatewayInterface
    {
        $configured = strtolower((string)config('payment_gateway', 'manual_stub'));
        return $this->gateways[$configured] ?? $this->gateways['manual_stub'];
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->gateways);
    }
}
