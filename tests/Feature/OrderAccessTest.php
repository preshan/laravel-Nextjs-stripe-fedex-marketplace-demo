<?php

beforeEach(function () {
    useDemoIntegrations();
});

it('requires access token or signature for order details', function () {
    $checkout = createCheckoutOrder();
    $orderNumber = $checkout['order']['order_number'];

    $this->getJson("/api/orders/{$orderNumber}")->assertForbidden();

    $this->getJson("/api/orders/{$orderNumber}?access_token={$checkout['access_token']}")
        ->assertOk()
        ->assertJsonPath('data.order_number', $orderNumber);
});

it('allows signed order urls', function () {
    $checkout = createCheckoutOrder();

    $this->getJson($checkout['order_access_url'])
        ->assertOk()
        ->assertJsonPath('data.order_number', $checkout['order']['order_number']);
});
