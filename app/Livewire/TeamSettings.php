<?php

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Buat Livewire Full-Page Component: App\Livewire\TeamSettings
 * - Route: /settings (RBAC: demo atau role lead).
 * - Form edit aturan workspace (work_start, work_end, amber_threshold, red_threshold, cooldown_minutes).
 * - CRUD Members lintas IT & Non-IT + fitur hubungkan/buat akun login User (email, password, role)
 *   untuk member terkait.
 * - Kartu salin Endpoint Webhook (/api/webhooks/{slug}/intake) + header X-WafGuard-Secret + contoh JSON.
 * - Badge status konfigurasi Jev (jangan pernah cetak API key mentah ke HTML!).
 */
