<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat readonly DTO: App\DTOs\JevEvaluationResult
 * Properti:
 * - DecisionSource $source ('jev' | 'fallback')
 * - float $criticalBlockerProb
 * - float $recoveryViolationProb
 * - int $cognitiveWeight (1..5)
 * - float $stickyRevisionProb
 * - Department $recommendedDomain
 * - string $recommendedAction ('allow'|'throttle_to_digest'|'reroute_to_peer'|'trip_circuit_breaker')
 * - ?int $selectedMemberId
 * - float $confidence (0.000..1.000)
 * - array $rawResponse
 * - array $stateSnapshot
 */
