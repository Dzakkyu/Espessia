<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Topping;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

test('menu exposes available products and toppings with database fields', function () {
    $product = Product::create(['flavor_name' => 'Chocolate', 'description' => 'Classic', 'base_price' => 6000, 'color_hex' => '#74452f', 'image_url' => '', 'is_available' => true]);
    $topping = Topping::create(['topping_name' => 'Meses Cokelat', 'category' => 'topping', 'price' => 1000, 'color_hex' => '#51301e', 'image_url' => '', 'is_available' => true]);

    $this->getJson('/api/menu')->assertOk()->assertJsonPath('products.0.flavor_name', $product->flavor_name)->assertJsonPath('products.0.base_price', $product->base_price)->assertJsonPath('toppings.0.topping_name', $topping->topping_name);
});

test('guest cannot create an order and is redirected to login', function () {
    $product = Product::create(['flavor_name' => 'Matcha', 'description' => 'Tea', 'base_price' => 6500, 'color_hex' => '#7eaa78', 'image_url' => '', 'is_available' => true]);

    $this->postJson('/api/orders', ['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'delivery_method' => 'delivery', 'pickup_point' => 'Poskamling RT 03 - 16.00', 'items' => [['product_id' => $product->id, 'quantity' => 1, 'topping_ids' => []]]])
        ->assertUnauthorized();

    $this->assertDatabaseCount('orders', 0);
});

test('authenticated buyer order uses database prices and persists selected toppings', function () {
    $buyer = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'phone' => '081234567891', 'password' => 'password123', 'role' => 'pembeli']);
    $product = Product::create(['flavor_name' => 'Matcha', 'description' => 'Tea', 'base_price' => 6500, 'color_hex' => '#7eaa78', 'image_url' => '', 'is_available' => true]);
    $topping = Topping::create(['topping_name' => 'Chips', 'category' => 'topping', 'price' => 1000, 'color_hex' => '#59311e', 'image_url' => '', 'is_available' => true]);

    $this->actingAs($buyer)->postJson('/api/orders', ['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'delivery_method' => 'delivery', 'pickup_point' => 'Poskamling RT 03 - 16.00', 'items' => [['product_id' => $product->id, 'quantity' => 1, 'topping_ids' => [$topping->id]]]])
        ->assertCreated()->assertJsonStructure(['order_code']);

    $this->assertDatabaseHas('orders', ['user_id' => $buyer->id, 'customer_name' => 'Budi', 'total_amount' => 9500, 'status' => 'menunggu']);
    $this->assertDatabaseHas('order_item_toppings', ['topping_id' => $topping->id, 'unit_topping_price' => 1000]);
});

test('seller can permanently delete a ready-to-sell product while retaining order history', function () {
    $seller = User::create(['name' => 'Admin', 'email' => 'archive@example.com', 'phone' => '081234567890', 'password' => 'password123', 'role' => 'penjual']);
    $product = Product::create(['flavor_name' => 'Vanilla', 'description' => 'Classic', 'base_price' => 6000, 'color_hex' => '#fff0d7', 'image_url' => '', 'is_available' => false, 'type' => 'default']);
    $order = Order::create(['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'order_code' => 'ESP-ARCHIVE-001', 'delivery_method' => 'pickup', 'pickup_point' => 'Warung Bu Siti - 17.00', 'total_amount' => 6000, 'status' => 'menunggu']);
    $item = $order->items()->create(['product_id' => $product->id, 'quantity' => 1, 'unit_base_price' => 6000, 'subtotal' => 6000]);

    $this->actingAs($seller)->deleteJson('/api/admin/products/'.$product->id)->assertOk()->assertJson(['deleted' => true]);

    $this->assertDatabaseMissing('products', ['id' => $product->id]);
    $this->assertDatabaseHas('order_items', ['id' => $item->id, 'product_id' => null, 'unit_base_price' => 6000]);
});

test('seller can upload product and topping images with decimal prices', function () {
    $seller = User::create(['name' => 'Admin', 'email' => 'upload@example.com', 'phone' => '081234567890', 'password' => 'password123', 'role' => 'penjual']);

    $this->actingAs($seller)->post('/api/admin/products', [
        'flavor_name' => 'Cokelat', 'base_price' => '6500.50', 'color_hex' => '#74452f', 'type' => 'default',
        'image' => UploadedFile::fake()->image('product.jpg'),
    ])->assertCreated()->assertJsonPath('base_price', 6501);

    $product = Product::where('flavor_name', 'Cokelat')->first();
    expect($product->image_data)->not->toBeNull();
    expect($product->image_mime)->toStartWith('image/');
    $this->get('/api/products/'.$product->id.'/image')->assertOk()->assertHeader('Content-Type', $product->image_mime);

    $this->actingAs($seller)->post('/api/admin/toppings', [
        'topping_name' => 'Meses', 'category' => 'topping', 'price' => '1000.50', 'color_hex' => '#51301e',
        'image' => UploadedFile::fake()->image('topping.jpg'),
    ])->assertCreated()->assertJsonPath('price', 1001);

    $topping = Topping::where('topping_name', 'Meses')->first();
    expect($topping->image_data)->not->toBeNull();
    expect($topping->image_mime)->toStartWith('image/');
    $this->get('/api/toppings/'.$topping->id.'/image')->assertOk()->assertHeader('Content-Type', $topping->image_mime);
});

test('buyer login redirects to builder and buyer cannot access seller dashboard', function () {
    $buyer = User::create(['name' => 'Budi', 'email' => 'budi@example.com', 'phone' => '081234567891', 'password' => 'password123', 'role' => 'pembeli']);

    $this->post('/login', ['email' => $buyer->email, 'password' => 'password123'])->assertRedirect('/');
    $this->get('/admin/dashboard')->assertForbidden();
});

test('seller can update order status while guest cannot access seller API', function () {
    $seller = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'phone' => '081234567890', 'password' => 'password123', 'role' => 'penjual']);
    $order = Order::create(['customer_name' => 'Budi', 'customer_phone' => '081234567891', 'order_code' => 'ESP-TEST-001', 'delivery_method' => 'pickup', 'pickup_point' => 'Warung Bu Siti - 17.00', 'total_amount' => 6000, 'status' => 'menunggu']);

    $this->actingAs($seller)->patchJson('/api/admin/orders/'.$order->id, ['status' => 'diproses'])->assertOk()->assertJsonPath('status', 'diproses');
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'diproses']);
    auth()->logout();
    $this->getJson('/api/admin/dashboard')->assertUnauthorized();
});
