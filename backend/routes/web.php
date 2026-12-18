<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\NearestCourierController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderCourierRouteController;
use App\Http\Controllers\ReverseGeocodeController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'orders.index' : 'login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'dispatcher'])->group(function () {
    Route::get('couriers/nearest', NearestCourierController::class)->name('couriers.nearest');
    Route::get('geocoding/reverse', ReverseGeocodeController::class)->name('geocoding.reverse');
    Route::get('orders/{order}/courier-route', OrderCourierRouteController::class)->name('orders.courier-route');
    Route::resource('orders', OrderController::class);
    Route::resource('couriers', CourierController::class)->except('show');
});
