<?php

use App\Http\Controllers\Api\WebhookIntakeController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => config('app.name')]));

Route::post('/webhooks/{slug}/intake', WebhookIntakeController::class)
    ->middleware('throttle:20,1')
    ->name('api.webhooks.intake');
