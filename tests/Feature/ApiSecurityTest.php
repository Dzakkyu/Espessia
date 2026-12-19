<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('buyer cannot access or manage seller API resources', function () {
    $buyer = User::create(['name' => 'Pembeli', 'email' => 'buyer@example.com', 'phone' => '081234567891', 'password' => 'password123', 'role' => 'pembeli']);

    $this->actingAs($buyer)->getJson('/api/admin/dashboard')->assertForbidden();
    $this->actingAs($buyer)->postJson('/api/admin/products', [
        'flavor_name' => 'Es Mangga',
        'base_price' => 9000,
        'color_hex' => '#ffcc00',
        'type' => 'default',
    ])->assertForbidden();
});

test('seller authorization policy allows only sellers to update orders', function () {
    $seller = User::create(['name' => 'Penjual', 'email' => 'seller@example.com', 'password' => 'password123', 'role' => 'penjual']);
    $buyer = User::create(['name' => 'Pembeli', 'email' => 'buyer@example.com', 'password' => 'password123', 'role' => 'pembeli']);
    $order = Order::create(['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'order_code' => 'ESP-POLICY-001', 'delivery_method' => 'pickup', 'pickup_point' => 'Rumah Nathan', 'total_amount' => 6000, 'status' => 'menunggu']);

    expect($seller->can('update', $order))->toBeTrue();
    expect($buyer->can('update', $order))->toBeFalse();
});

test('order validation rejects invalid delivery and pickup values', function () {
    $buyer = User::create(['name' => 'Pembeli', 'email' => 'buyer@example.com', 'password' => 'password123', 'role' => 'pembeli']);

    $this->actingAs($buyer)->postJson('/api/orders', [
        'customer_name' => 'B',
        'customer_phone' => 'abc',
        'delivery_method' => 'invalid',
        'pickup_point' => 'Tempat Tidak Valid',
        'items' => [],
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['customer_name', 'customer_phone', 'delivery_method', 'pickup_point', 'items']);

    $this->assertDatabaseCount('orders', 0);
});

test('unexpected product attributes are not mass assigned', function () {
    $seller = User::create(['name' => 'Penjual', 'email' => 'seller@example.com', 'password' => 'password123', 'role' => 'penjual']);

    $this->actingAs($seller)->postJson('/api/admin/products', [
        'flavor_name' => 'Es Mangga',
        'base_price' => 9000,
        'color_hex' => '#ffcc00',
        'type' => 'default',
        'unexpected_key' => 'must-not-be-saved',
    ])->assertCreated();

    $product = Product::where('flavor_name', 'Es Mangga')->firstOrFail();
    expect($product->getAttributes())->not->toHaveKey('unexpected_key');
});

test('order endpoint is rate limited after ten requests per minute', function () {
    $buyer = User::create(['name' => 'Pembeli', 'email' => 'buyer@example.com', 'password' => 'password123', 'role' => 'pembeli']);
    $payload = [
        'customer_name' => 'Budi',
        'customer_phone' => '081234567891',
        'delivery_method' => 'pickup',
        'pickup_point' => 'Rumah Nathan',
        'items' => [],
    ];

    for ($attempt = 1; $attempt <= 10; $attempt++) {
        $this->actingAs($buyer)->postJson('/api/orders', $payload);
    }

    $this->actingAs($buyer)->postJson('/api/orders', $payload)
        ->assertTooManyRequests()
        ->assertHeader('X-RateLimit-Limit', '10');
});
