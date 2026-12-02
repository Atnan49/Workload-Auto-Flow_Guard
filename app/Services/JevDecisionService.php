<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\JevDecisionService
 * Integrasi langsung TypeSafe AI System One API:
 * - Method: evaluate(Workspace $workspace, Ticket $ticket, Collection $members, CarbonInterface $at): JevEvaluationResult
 * - Baca config('services.jev') (provider: typesafe | openrouter, endpoint, model, api_key, timeout_ms=3000).
 * - Bangun state string terstruktur (detail tiket, jam efektif vs jam kerja, pemilik tiket awal
 *   jika revisi, serta snapshot load/circuit/skills seluruh kandidat member).
 * - Kirim 1x POST paralel dengan 7 questions bertipe:
 *   noul (is_critical_blocker, violates_recovery_boundary, is_sticky_revision),
 *   score 0..4 (cognitive_load_impact -> clamp((int) round(score) + 1, 1, 5)),
 *   choice (recommended_domain, recommended_action, selected_member_id).
 * - Hitung composite confidence: 0.5*action_prob + 0.3*domain_prob + 0.2*(abs(blocker-0.5)*2).
 * - Jika api_key kosong, HTTP gagal, timeout > 3 detik, atau JSON invalid -> panggil DeterministicFallbackEvaluator.
 */
