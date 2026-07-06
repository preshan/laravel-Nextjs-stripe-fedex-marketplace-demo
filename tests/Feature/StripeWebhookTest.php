<?php

it('requires signature when stripe is configured', function () {
    config([
        'services.stripe.secret' => 'sk_test_example',
        'services.stripe.webhook_secret' => 'whsec_example',
    ]);

    $this->postJson('/api/webhooks/stripe', [
        'type' => 'checkout.session.completed',
        'data' => ['object' => []],
    ])
        ->assertStatus(400)
        ->assertJsonFragment(['message' => 'Missing Stripe-Signature header.']);
});

it('fulfills orders from demo webhook payload when stripe is not configured', function () {
    useDemoIntegrations();

    $checkout = createCheckoutOrder();
    $orderNumber = $checkout['order']['order_number'];

    $this->postJson('/api/webhooks/stripe', [
        'type' => 'checkout.session.completed',
        'data' => [
            'object' => [
                'id' => 'cs_demo_webhook',
                'metadata' => ['order_number' => $orderNumber],
                'customer_details' => [
                    'email' => 'jane@example.com',
                    'name' => 'Jane Doe',
                ],
                'payment_intent' => 'pi_demo_webhook',
            ],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('handled', true)
        ->assertJsonPath('order_number', $orderNumber);

    $this->assertDatabaseHas('orders', [
        'order_number' => $orderNumber,
        'payment_status' => 'paid',
    ]);
});

it('returns handled false for unknown webhook events', function () {
    useDemoIntegrations();

    $this->postJson('/api/webhooks/stripe', [
        'type' => 'customer.created',
        'data' => ['object' => []],
    ])
        ->assertOk()
        ->assertJsonPath('handled', false);
});
