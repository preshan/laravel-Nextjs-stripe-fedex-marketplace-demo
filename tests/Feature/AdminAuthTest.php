<?php

beforeEach(function () {
    useAdminAuth();
});

it('returns token for valid admin credentials', function () {
    $this->postJson('/api/admin/login', [
        'email' => 'admin@test.demo',
        'password' => 'secret',
    ])
        ->assertOk()
        ->assertJsonPath('data.token', 'test-admin-token');
});

it('rejects invalid admin credentials', function () {
    $this->postJson('/api/admin/login', [
        'email' => 'admin@test.demo',
        'password' => 'wrong',
    ])->assertStatus(422);
});

it('rejects admin routes without token', function () {
    $this->getJson('/api/admin/orders')->assertUnauthorized();
});

it('accepts configured admin token', function () {
    $this->getJson('/api/admin/orders', adminHeaders())->assertOk();
});
