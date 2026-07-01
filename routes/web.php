<?php

use App\Http\Controllers\BiometricDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('biometrico')
    ->name('biometrico.')
    ->group(function () {
        Route::get('/panel', [BiometricDashboardController::class, 'index'])->name('dashboard');
    });