<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\DecisionSource;
use App\Enums\Department;

readonly class JevEvaluationResult
{
    /**
     * @param  array<string, mixed>  $rawResponse
     * @param  array<string, mixed>  $stateSnapshot
     */
    public function __construct(
        public DecisionSource $source,
        public float $criticalBlockerProb,
        public float $recoveryViolationProb,
        public int $cognitiveWeight,
        public float $stickyRevisionProb,
        public Department $recommendedDomain,
        public string $recommendedAction,
        public ?int $selectedMemberId,
        public float $confidence,
        public array $rawResponse,
        public array $stateSnapshot,
    ) {}
}
