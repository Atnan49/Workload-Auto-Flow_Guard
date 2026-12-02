<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Controller: App\Http\Controllers\AuthController
 * - login(Request $request): RedirectResponse
 *   (validasi email/password, Auth::attempt, set active_workspace_id ke primary 'nusashop',
 *    arahkan sesuai role: lead -> /control-room, cs -> /cs-desk, member -> /workspace)
 * - logout(Request $request): RedirectResponse
 */
