<?php

use App\Http\Controllers\EspessiaController;
use App\Http\Controllers\FreezerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ToppingController;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Topping;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::post('/iot/telemetry', [FreezerController::class, 'telemetry'])->middleware('throttle:iot-telemetry');
Route::get('/iot/commands/pending', [FreezerController::class, 'pendingCommands'])->middleware('throttle:iot-telemetry');
Route::post('/iot/commands/{freezerCommand}/ack', [FreezerController::class, 'acknowledge'])->middleware('throttle:iot-telemetry');

Route::post('/payments/midtrans/webhook', function (Request $request, MidtransService $midtrans) {
    $payload = $request->validate([
        'order_id' => ['required', 'string', 'max:100'],
        'status_code' => ['required', 'string', 'max:10'],
        'gross_amount' => ['required', 'string', 'max:20'],
        'signature_key' => ['required', 'string', 'size:128'],
        'transaction_status' => ['required', 'string', 'max:30'],
        'payment_type' => ['sometimes', 'string', 'max:50'],
        'transaction_id' => ['sometimes', 'string', 'max:100'],
    ]);

    abort_unless($midtrans->isValidSignature($payload), 403);

    $order = Order::where('order_code', $payload['order_id'])->firstOrFail();
    $transactionStatus = $payload['transaction_status'];
    $paymentStatus = match ($transactionStatus) {
        'capture', 'settlement' => 'paid',
        'pending' => 'pending',
        'deny', 'cancel', 'expire', 'failure' => 'failed',
        default => 'pending',
    };

    DB::transaction(function () use ($order, $payload, $paymentStatus, $transactionStatus): void {
        $previousStatus = $order->status;
        $order->update([
            'payment_status' => $paymentStatus,
            'payment_method' => 'midtrans',
            'status' => in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)
                ? 'dibatalkan'
                : $order->status,
        ]);

        Payment::updateOrCreate(
            ['order_id' => $order->id, 'provider_reference' => $payload['order_id']],
            [
                'provider' => 'midtrans',
                'status' => $paymentStatus,
                'gross_amount' => (int) $payload['gross_amount'],
                'payment_type' => $payload['payment_type'] ?? null,
                'transaction_id' => $payload['transaction_id'] ?? null,
                'payload' => $payload,
            ]
        );

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true) && $previousStatus !== 'dibatalkan') {
            foreach ($order->items()->with('product', 'toppings.topping')->get() as $item) {
                $item->product?->increment('stock', (int) $item->quantity);
                foreach ($item->toppings as $entry) {
                    $entry->topping?->increment('stock');
                }
            }
        }
    });

    return response()->json(['status' => 'accepted']);
})->middleware('throttle:api-order');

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
                Route::get('/admin/iot/devices', [FreezerController::class, 'index']);
                Route::get('/admin/iot/devices/{freezerDevice}', [FreezerController::class, 'status']);
            });
            Route::middleware('throttle:api-seller-write')->group(function (): void {
                Route::post('/admin/iot/devices', [FreezerController::class, 'store']);
                Route::patch('/admin/iot/devices/{freezerDevice}', [FreezerController::class, 'updateConfig']);
                Route::post('/admin/iot/devices/{freezerDevice}/restart', [FreezerController::class, 'restart']);
                Route::post('/admin/iot/devices/{freezerDevice}/rotate-token', [FreezerController::class, 'rotateToken']);
                Route::delete('/admin/iot/devices/{freezerDevice}', [FreezerController::class, 'destroy']);
            });
            Route::middleware('throttle:api-seller-read')->group(function (): void {
                Route::get('/iot/devices', [FreezerController::class, 'index']);
                Route::get('/iot/devices/{freezerDevice}', [FreezerController::class, 'status']);
            });
            Route::middleware('throttle:api-seller-write')->group(function (): void {
                Route::post('/iot/devices', [FreezerController::class, 'store']);
                Route::patch('/iot/devices/{freezerDevice}', [FreezerController::class, 'updateConfig']);
                Route::post('/iot/devices/{freezerDevice}/restart', [FreezerController::class, 'restart']);
                Route::post('/iot/devices/{freezerDevice}/rotate-token', [FreezerController::class, 'rotateToken']);
                Route::delete('/iot/devices/{freezerDevice}', [FreezerController::class, 'destroy']);
            });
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
