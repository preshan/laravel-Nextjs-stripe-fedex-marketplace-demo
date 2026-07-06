<?php

it('hides complete demo when demo mode is disabled', function () {
    config(['app.demo_mode' => false]);

    $this->postJson('/api/orders/ORD-NOTREAL/complete-demo')->assertNotFound();
});
