<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('actions')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('auth.register.submit');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('auth.login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');
});
