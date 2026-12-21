<?php

use App\Models\Product;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

test('menu separates ready-made products from custom builder flavors', function () {
    $readyMade = Product::create(['flavor_name' => 'Es Cokelat Siap', 'description' => 'Siap santap', 'base_price' => 8000, 'color_hex' => '#74452f', 'type' => 'default', 'is_available' => true]);
    $custom = Product::create(['flavor_name' => 'Vanila', 'description' => 'Rasa dasar', 'base_price' => 6000, 'color_hex' => '#fff0d7', 'type' => 'custom', 'is_available' => true]);

    $this->getJson('/api/menu')->assertOk()
        ->assertJsonPath('products.0.id', $custom->id)
        ->assertJsonPath('default_products.0.id', $readyMade->id);
});

test('menu replaces legacy cached model collections with serializable arrays', function () {
    $product = Product::create(['flavor_name' => 'Vanila', 'description' => 'Rasa dasar', 'base_price' => 6000, 'color_hex' => '#fff0d7', 'type' => 'custom', 'is_available' => true]);
    Cache::put('espessia.menu', ['products' => collect([$product]), 'default_products' => [], 'toppings' => []]);

    $this->getJson('/api/menu')
        ->assertOk()
        ->assertJsonPath('products.0.id', $product->id);

    expect(Cache::get('espessia.menu')['products'][0])->toBeArray();
});

test('ready-made product can be ordered without custom toppings', function () {
    $readyMade = Product::create(['flavor_name' => 'Es Cokelat Siap', 'description' => 'Siap santap', 'base_price' => 8000, 'color_hex' => '#74452f', 'type' => 'default', 'is_available' => true]);
    $buyer = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'password123', 'role' => 'pembeli']);

    $this->actingAs($buyer)->postJson('/api/orders', ['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'delivery_method' => 'pickup', 'pickup_point' => 'Rumah Nathan', 'items' => [['product_id' => $readyMade->id, 'quantity' => 2]]])
        ->assertCreated();

    $this->assertDatabaseHas('orders', ['customer_name' => 'Budi', 'total_amount' => 16000]);
});

test('custom products still accept toppings and ready-made products reject them', function () {
    $custom = Product::create(['flavor_name' => 'Vanila', 'description' => 'Rasa dasar', 'base_price' => 6000, 'color_hex' => '#fff0d7', 'type' => 'custom', 'is_available' => true]);
    $readyMade = Product::create(['flavor_name' => 'Es Cokelat Siap', 'description' => 'Siap santap', 'base_price' => 8000, 'color_hex' => '#74452f', 'type' => 'default', 'is_available' => true]);
    $topping = Topping::create(['topping_name' => 'Meses', 'category' => 'topping', 'price' => 1000, 'color_hex' => '#51301e', 'is_available' => true]);
    $buyer = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'password123', 'role' => 'pembeli']);
    $payload = ['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'delivery_method' => 'pickup', 'pickup_point' => 'Rumah Nathan', 'items' => [['product_id' => $custom->id, 'quantity' => 1, 'topping_ids' => [$topping->id]]]];

    $this->actingAs($buyer)->postJson('/api/orders', $payload)->assertCreated();
    $payload['items'][0]['product_id'] = $readyMade->id;
    $this->actingAs($buyer)->postJson('/api/orders', $payload)->assertUnprocessable();
});

test('seller can create products by type and guests cannot manage catalog', function () {
    $seller = User::create(['name' => 'Penjual', 'email' => 'seller@example.com', 'phone' => '081234567890', 'password' => 'password123', 'role' => 'penjual']);
    $payload = ['flavor_name' => 'Es Mangga', 'description' => 'Siap santap', 'base_price' => 9000, 'color_hex' => '#ffcc00', 'type' => 'default'];

    $this->actingAs($seller)->postJson('/api/admin/products', $payload)->assertCreated()->assertJsonPath('type', 'default');
    $this->assertDatabaseHas('products', ['flavor_name' => 'Es Mangga', 'type' => 'default']);
    auth()->logout();
    $this->postJson('/api/admin/products', $payload)->assertUnauthorized();
});
