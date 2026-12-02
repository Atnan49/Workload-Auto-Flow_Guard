<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Controller: App\Http\Controllers\Api\WebhookIntakeController
 * - __invoke(WebhookIntakeRequest $request, string $slug, CircuitBreakerEngine $engine): JsonResponse
 * - Cari Workspace berdasarkan $slug (404 jika tidak ada).
 * - Verifikasi header 'X-WafGuard-Secret' memakai hash_equals($workspace->webhook_secret, $header);
 *   jika tidak cocok kembalikan 401 JSON.
 * - Buat Ticket (source: WEBHOOK), jalankan $engine->routeTicket($ticket),
 *   kembalikan 201 JSON berisi tracking_code, status, action, decision_source, confidence.
 */
