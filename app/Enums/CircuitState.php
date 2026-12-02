<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat PHP 8.4 backed string enum: App\Enums\CircuitState
 * Status Circuit Breaker per anggota tim:
 * - CLOSED    = 'CLOSED'    (Hijau: kapasitas aman < amber_threshold)
 * - HALF_OPEN = 'HALF-OPEN' (Kuning: waspada / sedang Deep Focus / Cooldown ringan)
 * - OPEN      = 'OPEN'      (Merah: overload >= red_threshold atau circuit tripped)
 */
