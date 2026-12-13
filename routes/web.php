<?php

use App\Http\Controllers\EspassiaController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ToppingController;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [EspassiaController::class, 'home'])->name('home');
Route::get('/login', [EspassiaController::class, 'login'])->name('login');
Route::post('/login', [EspassiaController::class, 'authenticate']);
Route::post('/register', [EspassiaController::class, 'register']);
Route::post('/logout', [EspassiaController::class, 'logout'])->middleware('auth');
Route::get('/my-orders', [EspassiaController::class, 'myOrders'])->middleware('auth');
Route::get('/admin/dashboard', fn () => view('admin', ['mode' => 'dashboard']))->middleware(['auth', 'seller'])->name('admin.dashboard');
Route::get('/api/menu', [EspassiaController::class, 'menu']);
Route::post('/api/orders', [EspassiaController::class, 'createOrder'])->middleware('auth');
Route::get('/api/orders/mine', fn (Request $request) => response()->json($request->user()->orders()->with('items.product', 'items.toppings.topping')->latest()->get()))->middleware('auth');
Route::get('/api/admin/dashboard', [EspassiaController::class, 'dashboard'])->middleware(['auth', 'seller']);
Route::get('/api/admin/orders', fn () => response()->json(Order::with('items.product', 'items.toppings.topping')->latest()->get()))->middleware(['auth', 'seller']);
Route::patch('/api/admin/orders/{order}', [EspassiaController::class, 'orderStatus'])->middleware(['auth', 'seller']);
Route::apiResource('/api/admin/products', ProductController::class)->middleware(['auth', 'seller']);
Route::apiResource('/api/admin/toppings', ToppingController::class)->middleware(['auth', 'seller']);
