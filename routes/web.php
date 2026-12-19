<?php

use App\Http\Controllers\EspessiaController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ToppingController;
use App\Models\Order;
use App\Models\Product;
use App\Models\Topping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [EspessiaController::class, 'home'])->name('home');
Route::get('/api/products/{product}/image', function (Product $product) {
    abort_unless($product->image_data !== null, 404);

    return response($product->image_data)->header('Content-Type', $product->image_mime ?: 'application/octet-stream')->header('Cache-Control', 'public, max-age=86400');
})->name('products.image');
Route::get('/api/toppings/{topping}/image', function (Topping $topping) {
    abort_unless($topping->image_data !== null, 404);

    return response($topping->image_data)->header('Content-Type', $topping->image_mime ?: 'application/octet-stream')->header('Cache-Control', 'public, max-age=86400');
})->name('toppings.image');
Route::get('/login', [EspessiaController::class, 'login'])->name('login');
Route::post('/login', [EspessiaController::class, 'authenticate']);
Route::post('/register', [EspessiaController::class, 'register']);
Route::post('/logout', [EspessiaController::class, 'logout'])->middleware('auth');
Route::get('/my-orders', [EspessiaController::class, 'myOrders'])->middleware('auth');
Route::get('/admin/dashboard', fn () => view('admin', ['mode' => 'dashboard']))->middleware(['auth', 'seller'])->name('admin.dashboard');
Route::get('/api/menu', [EspessiaController::class, 'menu']);
Route::post('/api/orders', [EspessiaController::class, 'createOrder'])->middleware('auth');
Route::get('/api/orders/mine', fn (Request $request) => response()->json($request->user()->orders()->with('items.product', 'items.toppings.topping')->latest()->get()))->middleware('auth');
Route::get('/api/admin/dashboard', [EspessiaController::class, 'dashboard'])->middleware(['auth', 'seller']);
Route::get('/api/admin/orders', fn () => response()->json(Order::with('items.product', 'items.toppings.topping')->latest()->get()))->middleware(['auth', 'seller']);
Route::patch('/api/admin/orders/{order}', [EspessiaController::class, 'orderStatus'])->middleware(['auth', 'seller']);
Route::apiResource('/api/admin/products', ProductController::class)->middleware(['auth', 'seller']);
Route::apiResource('/api/admin/toppings', ToppingController::class)->middleware(['auth', 'seller']);
