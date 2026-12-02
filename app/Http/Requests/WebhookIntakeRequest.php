<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat FormRequest: App\Http\Requests\WebhookIntakeRequest
 * - Validasi payload JSON masuk pada POST /api/webhooks/{slug}/intake:
 *   title (required|string|max:180), description (required|string|max:5000),
 *   ticket_type (nullable|in enum TicketType), reporter_name (nullable|string|max:100),
 *   parent_tracking_code (nullable|string|max:24).
 */
