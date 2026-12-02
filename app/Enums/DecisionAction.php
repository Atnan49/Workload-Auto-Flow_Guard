<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat PHP 8.4 backed string enum: App\Enums\DecisionAction
 * Aksi yang diputuskan CircuitBreakerEngine & dicatat di decision_logs:
 * - ALLOW         = 'ALLOW'
 * - THROTTLE      = 'THROTTLE'
 * - REROUTE       = 'REROUTE'
 * - TRIP_CIRCUIT  = 'TRIP_CIRCUIT'
 * - ESCALATE_LEAD = 'ESCALATE_LEAD'
 */
