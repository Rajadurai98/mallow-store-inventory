<?php

use App\Http\Controllers\BillingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BillingController::class, 'index'])
    ->name('home');

Route::get('/billing', [BillingController::class, 'index'])
    ->name('billing.index');
