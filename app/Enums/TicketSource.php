<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat PHP 8.4 backed string enum: App\Enums\TicketSource
 * Asal masuk laporan/tiket:
 * - CUSTOMER_PORTAL = 'customer_portal' (dari form publik /lapor)
 * - CS_DESK         = 'cs_desk'         (dicatat CS dari WA/telepon/DM lalu dieskalasi)
 * - WEBHOOK         = 'webhook'         (dari POST /api/webhooks/{slug}/intake)
 * - SIMULATOR       = 'simulator'       (dari Chaos Simulator di Control Room)
 */
