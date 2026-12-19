<?php

use App\Http\Controllers\EspessiaController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', [EspessiaController::class, 'home'])->name('home');
Route::get('/health', function () {
    $checks = [
        'database' => true,
        'cache' => true,
    ];

    try {
        DB::select('SELECT 1');
    } catch (Throwable) {
        $checks['database'] = false;
    }

    try {
        Cache::put('health.check', true, 10);
        $checks['cache'] = Cache::get('health.check') === true;
    } catch (Throwable) {
        $checks['cache'] = false;
    }

    $healthy = ! in_array(false, $checks, true);

    return response()->json([
        'status' => $healthy ? 'ok' : 'degraded',
        'checks' => $checks,
    ], $healthy ? 200 : 503);
})->name('health');
Route::get('/api-docs', function () {
    $html = <<<'HTML'
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dokumentasi API Espessia</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui.css">
    <style>body{margin:0}#swagger-ui{max-width:1200px;margin:auto}</style>
</head>
<body>
<div id="swagger-ui"></div>
<script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
<script>window.ui=SwaggerUIBundle({url:'/openapi.yaml',dom_id:'#swagger-ui',deepLinking:true,presets:[SwaggerUIBundle.presets.apis,SwaggerUIBundle.SwaggerUIStandalonePreset],layout:'BaseLayout'})</script>
</body>
</html>
HTML;

    return response($html)->header('Content-Type', 'text/html')->header('Cache-Control', 'no-store');
})->name('api.docs');
Route::get('/login', [EspessiaController::class, 'login'])->name('login');
Route::post('/login', [EspessiaController::class, 'authenticate'])->middleware('throttle:login');
Route::post('/register', [EspessiaController::class, 'register'])->middleware('throttle:register');
Route::post('/logout', [EspessiaController::class, 'logout'])->middleware('auth');
Route::get('/forgot-password', [EspessiaController::class, 'forgotPasswordForm'])->middleware('guest')->name('password.request');
Route::post('/forgot-password', [EspessiaController::class, 'sendResetLink'])->middleware(['guest', 'throttle:register'])->name('password.email');
Route::get('/reset-password/{token}', [EspessiaController::class, 'resetPasswordForm'])->middleware('guest')->name('password.reset');
Route::post('/reset-password', [EspessiaController::class, 'resetPassword'])->middleware(['guest', 'throttle:register'])->name('password.update');
Route::get('/my-orders', [EspessiaController::class, 'myOrders'])->middleware('auth');
Route::get('/admin/dashboard', fn () => view('admin', ['mode' => 'dashboard']))->middleware(['auth', 'seller'])->name('admin.dashboard');
