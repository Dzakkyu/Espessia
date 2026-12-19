<?php

use App\Http\Controllers\EspessiaController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ToppingController;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\Topping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function (): void {
    Route::get('/products/{product}/image', function (Product $product) {
        abort_unless($product->image_data !== null, 404);

        return response($product->image_data)
            ->header('Content-Type', $product->image_mime ?: 'application/octet-stream')
            ->header('Cache-Control', 'public, max-age=86400');
    })->name('products.image');

    Route::get('/toppings/{topping}/image', function (Topping $topping) {
        abort_unless($topping->image_data !== null, 404);

        return response($topping->image_data)
            ->header('Content-Type', $topping->image_mime ?: 'application/octet-stream')
            ->header('Cache-Control', 'public, max-age=86400');
    })->name('toppings.image');

    Route::get('/menu', [EspessiaController::class, 'menu'])->middleware('throttle:api-menu');

    Route::middleware('auth')->group(function (): void {
        Route::post('/orders', [EspessiaController::class, 'createOrder'])->middleware('throttle:api-order');
        Route::get('/orders/mine', fn (Request $request) => OrderResource::collection(
            $request->user()->orders()
                ->with('items.product', 'items.toppings.topping')
                ->latest()
                ->paginate(10)
        )->response()->header('Cache-Control', 'no-store'))->middleware('throttle:api-seller-read');

        Route::middleware('seller')->group(function (): void {
            Route::middleware('throttle:api-seller-read')->group(function (): void {
                Route::get('/admin/dashboard', [EspessiaController::class, 'dashboard']);
                Route::get('/admin/orders', fn () => OrderResource::collection(
                    Order::with('items.product', 'items.toppings.topping')->latest()->paginate(20)
                ));
            });
            Route::middleware('throttle:api-seller-write')->group(function (): void {
                Route::patch('/admin/orders/{order}', [EspessiaController::class, 'orderStatus']);
            });
            Route::middleware('throttle:api-seller-read')->group(function (): void {
                Route::get('/admin/products', [ProductController::class, 'index']);
                Route::get('/admin/products/{product}', [ProductController::class, 'show']);
                Route::get('/admin/toppings', [ToppingController::class, 'index']);
                Route::get('/admin/toppings/{topping}', [ToppingController::class, 'show']);
            });
            Route::middleware('throttle:api-seller-write')->group(function (): void {
                Route::post('/admin/products', [ProductController::class, 'store']);
                Route::match(['put', 'patch'], '/admin/products/{product}', [ProductController::class, 'update']);
                Route::delete('/admin/products/{product}', [ProductController::class, 'destroy']);
                Route::post('/admin/toppings', [ToppingController::class, 'store']);
                Route::match(['put', 'patch'], '/admin/toppings/{topping}', [ToppingController::class, 'update']);
                Route::delete('/admin/toppings/{topping}', [ToppingController::class, 'destroy']);
            });
        });
    });
});
