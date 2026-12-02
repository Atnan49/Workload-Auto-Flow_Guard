<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'app' => config('app.name')]));

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Daftarkan route API webhook di sini (JANGAN edit routes/web.php milik Wibi):
 * - Route::post('/webhooks/{slug}/intake', WebhookIntakeController::class)
 *       ->middleware('throttle:20,1');
 */
