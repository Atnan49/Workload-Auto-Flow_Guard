<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\DeterministicFallbackEvaluator
 * - Method: evaluate(Workspace $workspace, Ticket $ticket, Collection $members, CarbonInterface $at, bool $withinWorkHours): JevEvaluationResult
 * - Berikan skor deterministik identik skema JevEvaluationResult saat API Jev offline/kosong:
 *   bedakan blocker produksi nyata ('error 500', 'payment', 'down', 'checkout', 'vip')
 *   dari pseudo-urgent kosmetik ('warna', 'banner', 'ganti teks', 'urgent banget').
 * - Selalu set source = DecisionSource::FALLBACK.
 */
