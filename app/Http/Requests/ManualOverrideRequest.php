<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat FormRequest: App\Http\Requests\ManualOverrideRequest
 * - Validasi aksi Manual Override Team Lead:
 *   target_member_id (required|integer|exists:members,id),
 *   override_reason (required|string|min:5|max:500).
 */
