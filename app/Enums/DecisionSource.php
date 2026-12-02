<?php

/*
 * INSTRUKSI FAQIH (Branch: feat/database-schema)
 * ---------------------------------------------------------------------------
 * Buat PHP 8.4 backed string enum: App\Enums\DecisionSource
 * Sumber evaluasi keputusan:
 * - JEV      = 'jev'      (API langsung TypeSafe AI / OpenRouter)
 * - FALLBACK = 'fallback' (DeterministicFallbackEvaluator saat key kosong/timeout)
 */
