<?php

namespace App\Contracts\Payment;

use App\Models\Order;

interface PaymentGateway
{
    public function hasCredentials(): bool;

    /**
     * @return array{mode: string, checkout_url: string, session_id: string}
     */
    public function createCheckoutSession(Order $order, string $successUrl, string $cancelUrl): array;

    public function confirmCheckoutSession(string $sessionId, ?string $orderNumber = null): Order;

    public function markDemoPaid(Order $order): Order;

    /**
     * @return array{handled: bool, order?: Order|null}
     */
    public function handleWebhook(string $payload, ?string $signature): array;

    /**
     * @return array<string, mixed>
     */
    public function status(): array;
}
