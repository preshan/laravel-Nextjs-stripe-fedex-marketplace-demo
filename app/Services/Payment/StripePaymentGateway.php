<?php

namespace App\Services\Payment;

use App\Contracts\Payment\PaymentGateway;
use App\Models\Customer;
use App\Models\Order;
use App\Services\OrderPaymentService;
use App\Services\SettlementService;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Stripe;
use Stripe\Webhook;

class StripePaymentGateway implements PaymentGateway
{
    public function __construct(
        private readonly SettlementService $settlementService,
        private readonly OrderPaymentService $orderPaymentService,
    ) {
        if ($this->hasCredentials()) {
            Stripe::setApiKey(config('services.stripe.secret'));
        }
    }

    public function hasCredentials(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    public function createCheckoutSession(Order $order, string $successUrl, string $cancelUrl): array
    {
        if (! $this->hasCredentials()) {
            return [
                'mode' => 'demo',
                'checkout_url' => rtrim(config('app.frontend_url'), '/').'/checkout/success?order='.$order->order_number.'&demo=1',
                'session_id' => 'demo_'.$order->order_number,
            ];
        }

        $lineItems = $order->items->map(function ($item) use ($order) {
            $productData = ['name' => $item->product_name];
            if ($item->designer) {
                $productData['description'] = 'Designer: '.$item->designer;
            }

            return [
                'price_data' => [
                    'currency' => strtolower($order->currency),
                    'product_data' => $productData,
                    'unit_amount' => $item->unit_price_cents,
                ],
                'quantity' => $item->quantity,
            ];
        })->values()->all();

        if ($order->shipping_cents > 0) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => strtolower($order->currency),
                    'product_data' => [
                        'name' => 'Shipping — '.($order->shipping_service ?: 'FedEx'),
                    ],
                    'unit_amount' => $order->shipping_cents,
                ],
                'quantity' => 1,
            ];
        }

        $session = Session::create([
            'mode' => 'payment',
            'customer_creation' => 'always',
            'customer_email' => $order->shipping_email,
            'success_url' => $successUrl.'?order='.$order->order_number.'&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $cancelUrl.'?order='.$order->order_number,
            'line_items' => $lineItems,
            'metadata' => [
                'order_number' => $order->order_number,
                'order_id' => (string) $order->id,
            ],
            'payment_intent_data' => [
                'metadata' => [
                    'order_number' => $order->order_number,
                    'order_id' => (string) $order->id,
                ],
            ],
            'shipping_address_collection' => [
                'allowed_countries' => ['US', 'CA', 'GB', 'FR', 'DE', 'NG', 'GH'],
            ],
        ]);

        $order->update([
            'stripe_checkout_session_id' => $session->id,
        ]);

        return [
            'mode' => 'live',
            'checkout_url' => $session->url,
            'session_id' => $session->id,
        ];
    }

    public function confirmCheckoutSession(string $sessionId, ?string $orderNumber = null): Order
    {
        if (! $this->hasCredentials()) {
            abort(422, 'Stripe is not configured.');
        }

        $session = Session::retrieve($sessionId, [
            'expand' => ['customer', 'payment_intent', 'customer_details'],
        ]);

        if (($session->payment_status ?? null) !== 'paid' && ($session->status ?? null) !== 'complete') {
            abort(422, 'Stripe session is not paid yet.');
        }

        $metaOrder = data_get($session, 'metadata.order_number');
        if ($orderNumber && $metaOrder && $metaOrder !== $orderNumber) {
            abort(422, 'Session does not match this order.');
        }

        $order = $this->fulfillCheckoutSession($session);

        if (! $order) {
            abort(404, 'Order not found for Stripe session.');
        }

        return $order->load(['items', 'customer', 'shippingLabel']);
    }

    public function status(): array
    {
        $configured = $this->hasCredentials();
        $mode = 'demo';

        if ($configured) {
            $secret = (string) config('services.stripe.secret');
            $mode = str_starts_with($secret, 'sk_live_') ? 'live' : 'test';
        }

        return [
            'provider' => 'stripe',
            'configured' => $configured,
            'mode' => $mode,
            'publishable_key_set' => filled(config('services.stripe.key')),
            'webhook_secret_set' => filled(config('services.stripe.webhook_secret')),
        ];
    }

    public function markDemoPaid(Order $order): Order
    {
        $customer = Customer::query()->updateOrCreate(
            ['email' => $order->shipping_email],
            [
                'name' => $order->shipping_name,
                'phone' => $order->shipping_phone,
                'stripe_customer_id' => 'demo_cus_'.$order->order_number,
                'stripe_payload' => [
                    'source' => 'demo_checkout',
                    'email' => $order->shipping_email,
                    'name' => $order->shipping_name,
                ],
            ]
        );

        $settlement = $this->settlementService->settle(
            $order->total_cents,
            $order->currency
        );

        return $this->orderPaymentService->completePayment($order, [
            'customer_id' => $customer->id,
            'status' => 'paid',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'stripe_payment_intent_id' => 'demo_pi_'.$order->order_number,
            'stripe_payload' => ['mode' => 'demo'],
            ...$settlement,
        ]);
    }

    public function handleWebhook(string $payload, ?string $signature): array
    {
        $secret = config('services.stripe.webhook_secret');

        if ($this->hasCredentials()) {
            if (! filled($secret)) {
                throw new \RuntimeException('STRIPE_WEBHOOK_SECRET is required when Stripe credentials are configured.');
            }

            if (! filled($signature)) {
                throw new \RuntimeException('Missing Stripe-Signature header.');
            }

            $event = Webhook::constructEvent($payload, $signature, $secret);
            $type = $event->type;
            $object = $event->data->object;
        } else {
            $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
            $type = $data['type'] ?? '';
            $object = (object) ($data['data']['object'] ?? []);
        }

        if ($type === 'checkout.session.completed') {
            return ['handled' => true, 'order' => $this->fulfillCheckoutSession($object)];
        }

        if ($type === 'payment_intent.succeeded') {
            return ['handled' => true, 'order' => $this->fulfillPaymentIntent($object)];
        }

        return ['handled' => false];
    }

    private function fulfillCheckoutSession(object $session): ?Order
    {
        $orderNumber = data_get($session, 'metadata.order_number')
            ?? data_get($session, 'metadata')['order_number'] ?? null;

        $order = Order::query()
            ->when($orderNumber, fn ($q) => $q->where('order_number', $orderNumber))
            ->when(! $orderNumber, fn ($q) => $q->where('stripe_checkout_session_id', data_get($session, 'id')))
            ->first();

        if (! $order || $order->payment_status === 'paid') {
            return $order;
        }

        $customerDetails = data_get($session, 'customer_details') ?? data_get($session, 'customer_details', []);
        $shippingDetails = data_get($session, 'shipping_details') ?? data_get($session, 'collected_information.shipping_details');

        $email = data_get($customerDetails, 'email') ?: $order->shipping_email;
        $name = data_get($customerDetails, 'name') ?: data_get($shippingDetails, 'name') ?: $order->shipping_name;
        $phone = data_get($customerDetails, 'phone') ?: $order->shipping_phone;

        $customer = Customer::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'phone' => $phone,
                'stripe_customer_id' => data_get($session, 'customer') ?: ('cus_'.$order->order_number),
                'stripe_payload' => json_decode(json_encode($customerDetails), true),
            ]
        );

        $address = data_get($shippingDetails, 'address') ?? data_get($customerDetails, 'address');
        $settlement = $this->settlementService->settle($order->total_cents, $order->currency);

        $fulfilled = $this->orderPaymentService->completePayment($order, [
            'customer_id' => $customer->id,
            'status' => 'paid',
            'payment_status' => 'paid',
            'paid_at' => now(),
            'stripe_checkout_session_id' => data_get($session, 'id') ?: $order->stripe_checkout_session_id,
            'stripe_payment_intent_id' => data_get($session, 'payment_intent'),
            'stripe_payload' => json_decode(json_encode($session), true),
            'shipping_name' => $name ?: $order->shipping_name,
            'shipping_email' => $email,
            'shipping_phone' => $phone,
            'shipping_line1' => data_get($address, 'line1') ?: $order->shipping_line1,
            'shipping_line2' => data_get($address, 'line2') ?: $order->shipping_line2,
            'shipping_city' => data_get($address, 'city') ?: $order->shipping_city,
            'shipping_state' => data_get($address, 'state') ?: $order->shipping_state,
            'shipping_postal_code' => data_get($address, 'postal_code') ?: $order->shipping_postal_code,
            'shipping_country' => data_get($address, 'country') ?: $order->shipping_country,
            ...$settlement,
        ]);

        Log::info('Stripe checkout completed', ['order' => $fulfilled->order_number]);

        return $fulfilled;
    }

    private function fulfillPaymentIntent(object $paymentIntent): ?Order
    {
        $order = Order::query()
            ->where('stripe_payment_intent_id', data_get($paymentIntent, 'id'))
            ->first();

        if (! $order || $order->payment_status === 'paid') {
            return $order;
        }

        return $this->fulfillCheckoutSession((object) [
            'id' => $order->stripe_checkout_session_id,
            'customer_details' => [
                'email' => $order->shipping_email,
                'name' => $order->shipping_name,
                'phone' => $order->shipping_phone,
            ],
            'payment_intent' => data_get($paymentIntent, 'id'),
            'metadata' => ['order_number' => $order->order_number],
        ]);
    }
}
