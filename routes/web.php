<?php

use App\Http\Controllers\EspessiaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EspessiaController::class, 'home'])->name('home');
Route::get('/api-docs', fn () => response()->file(public_path('openapi.yaml'), [
    'Content-Type' => 'application/yaml',
    'Cache-Control' => 'no-store',
]))->name('api.docs');
Route::get('/login', [EspessiaController::class, 'login'])->name('login');
Route::post('/login', [EspessiaController::class, 'authenticate'])->middleware('throttle:login');
Route::post('/register', [EspessiaController::class, 'register'])->middleware('throttle:register');
Route::post('/logout', [EspessiaController::class, 'logout'])->middleware('auth');
Route::get('/my-orders', [EspessiaController::class, 'myOrders'])->middleware('auth');
Route::get('/admin/dashboard', fn () => view('admin', ['mode' => 'dashboard']))->middleware(['auth', 'seller'])->name('admin.dashboard');
