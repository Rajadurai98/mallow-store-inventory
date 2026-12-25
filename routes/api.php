<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/products/low-stock', [ProductController::class, 'lowStock']);

Route::get('/customers/lookup', [OrderController::class, 'lookupCustomer']);

Route::post('/orders', [OrderController::class, 'store']);

Route::get('/customers/orders', [OrderController::class, 'history']);
