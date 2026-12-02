<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat FormRequest: App\Http\Requests\IntakeTicketRequest
 * - Validasi input laporan publik (/lapor) & CS desk:
 *   ticket_type (in enum TicketType), title (required|string|max:180),
 *   description (required|string|max:5000), reporter_name (nullable|string|max:100),
 *   reporter_contact (nullable|string|max:100), parent_tracking_code (nullable|string|max:24).
 */
