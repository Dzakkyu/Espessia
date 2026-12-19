<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('buyer sees own order history and never other buyers orders', function () {
    $buyer = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'password123', 'role' => 'pembeli']);
    $otherBuyer = User::create(['name' => 'Siti', 'email' => 'siti@example.com', 'password' => 'password123', 'role' => 'pembeli']);
    $product = Product::create(['flavor_name' => 'Matcha', 'description' => 'Tea', 'base_price' => 6500, 'color_hex' => '#7eaa78', 'image_url' => '']);
    $ownOrder = Order::create(['user_id' => $buyer->id, 'customer_name' => 'Budi', 'customer_phone' => '081234567891', 'order_code' => 'ESP-TEST-OWN', 'delivery_method' => 'pickup', 'pickup_point' => 'Warung Bu Siti - 17.00', 'total_amount' => 6500, 'status' => 'menunggu']);
    $otherOrder = Order::create(['user_id' => $otherBuyer->id, 'customer_name' => 'Siti', 'customer_phone' => '081234567892', 'order_code' => 'ESP-TEST-OTHER', 'delivery_method' => 'pickup', 'pickup_point' => 'Warung Bu Siti - 17.00', 'total_amount' => 6500, 'status' => 'menunggu']);
    OrderItem::create(['order_id' => $ownOrder->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_base_price' => 6500, 'subtotal' => 6500]);
    OrderItem::create(['order_id' => $otherOrder->id, 'product_id' => $product->id, 'quantity' => 1, 'unit_base_price' => 6500, 'subtotal' => 6500]);

    $this->actingAs($buyer)->get('/my-orders')->assertOk()->assertSee('ESP-TEST-OWN')->assertDontSee('ESP-TEST-OTHER')->assertSee('Matcha');
});

test('signed-in buyer checkout creates order visible in history', function () {
    $buyer = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'password' => 'password123', 'role' => 'pembeli']);
    $product = Product::create(['flavor_name' => 'Matcha', 'description' => 'Tea', 'base_price' => 6500, 'color_hex' => '#7eaa78', 'image_url' => '']);
    $topping = Topping::create(['topping_name' => 'Chips', 'category' => 'topping', 'price' => 1000, 'color_hex' => '#59311e', 'image_url' => '']);

    $response = $this->actingAs($buyer)->postJson('/api/orders', ['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'delivery_method' => 'pickup', 'pickup_point' => 'Rumah Nathan', 'items' => [['product_id' => $product->id, 'quantity' => 1, 'topping_ids' => [$topping->id]]]]);

    $response->assertCreated()->assertJsonStructure(['order_code']);
    $this->assertDatabaseHas('orders', ['user_id' => $buyer->id, 'customer_name' => 'Budi', 'total_amount' => 7500]);
    $this->get('/my-orders')->assertOk()->assertSee($response->json('order_code'))->assertSee('Matcha')->assertSee('Chips');
});

test('buyer order history API paginates results', function () {
    $buyer = User::create(['name' => 'Budi', 'email' => 'budi-pages@example.com', 'password' => 'password123', 'role' => 'pembeli']);

    foreach (range(1, 12) as $number) {
        Order::create([
            'user_id' => $buyer->id,
            'customer_name' => 'Budi',
            'customer_phone' => '081234567891',
            'order_code' => 'ESP-PAGE-'.$number,
            'delivery_method' => 'pickup',
            'pickup_point' => 'Rumah Nathan',
            'total_amount' => 6000,
            'status' => 'menunggu',
        ]);
    }

    $this->actingAs($buyer)->getJson('/api/orders/mine')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('links.next', fn ($url) => is_string($url));
});
