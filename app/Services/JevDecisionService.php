<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\JevEvaluationResult;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class JevDecisionService
{
    public function __construct(
        private readonly DeterministicFallbackEvaluator $fallback,
    ) {}

    /**
     * @param  Collection<int, Member>  $members
     */
    public function evaluate(
        Workspace $workspace,
        Ticket $ticket,
        Collection $members,
        CarbonInterface $at,
    ): JevEvaluationResult {
        $withinWorkHours = $this->isWithinWorkspaceHours($workspace, $at);
        $apiKey = (string) config('services.jev.api_key', '');

        if (trim($apiKey) === '') {
            return $this->fallback->evaluate($workspace, $ticket, $members, $at, $withinWorkHours);
        }

        $endpoint = (string) config('services.jev.endpoint', 'https://api.typesafe.ai/v1/systemone');
        $model = (string) config('services.jev.model', 'jev-latest');
        $timeoutSec = max(0.5, ((int) config('services.jev.timeout_ms', 3000)) / 1000);
        $snapshot = $this->fallback->buildSnapshot($workspace, $ticket, $members, $at, $withinWorkHours);

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->asJson()
                ->timeout($timeoutSec)
                ->post($endpoint, [
                    'model' => $model,
                    'state' => [
                        'ticket' => [
                            'title' => $ticket->title,
                            'description' => $ticket->description,
                            'type' => $ticket->ticket_type->value,
                            'parent_ticket_owner_id' => $ticket->parentTicket?->assigned_member_id,
                        ],
                        'clock' => [
                            'effective_time' => $at->format('H:i'),
                            'within_work_hours' => $withinWorkHours,
                            'work_start' => $workspace->work_start,
                            'work_end' => $workspace->work_end,
                        ],
                        'members' => $snapshot['members'],
                    ],
                    'questions' => $this->buildQuestions($members),
                ]);

            if (! $response->successful()) {
                return $this->fallback->evaluate($workspace, $ticket, $members, $at, $withinWorkHours);
            }

            $json = $response->json();
            if (! is_array($json) || ! isset($json['answers']) || ! is_array($json['answers'])) {
                return $this->fallback->evaluate($workspace, $ticket, $members, $at, $withinWorkHours);
            }

            return $this->parseAnswers($json['answers'], $json, $snapshot, $members);
        } catch (Throwable) {
            return $this->fallback->evaluate($workspace, $ticket, $members, $at, $withinWorkHours);
        }
    }

    private function isWithinWorkspaceHours(Workspace $workspace, CarbonInterface $at): bool
    {
        $start = $workspace->work_start ?: '09:00';
        $end = $workspace->work_end ?: '18:00';
        $hm = CarbonImmutable::instance($at)
            ->setTimezone($workspace->timezone ?: 'Asia/Jakarta')
            ->format('H:i');

        return $start <= $end ? ($hm >= $start && $hm <= $end) : ($hm >= $start || $hm <= $end);
    }

    /**
     * @param  Collection<int, Member>  $members
     * @return array<string, mixed>
     */
    private function buildQuestions(Collection $members): array
    {
        $memberCriteria = ['none' => 'No single member suitable; hold or escalate'];
        foreach ($members as $member) {
            $skills = implode(', ', $member->skills ?? []);
            $memberCriteria['member_'.$member->id] = "{$member->name} ({$member->department->value}, load {$member->active_load_pct}%, state {$member->circuit_state->value}, skills: {$skills})";
        }

        return [
            'is_critical_blocker' => [
                'type' => 'noul',
                'prompt' => 'Probability this request is a real production outage, payment failure, or VIP blocker.',
            ],
            'violates_recovery_boundary' => [
                'type' => 'noul',
                'prompt' => 'Probability that routing this immediately violates employee after-hours recovery or deep focus.',
            ],
            'is_sticky_revision' => [
                'type' => 'noul',
                'prompt' => 'Probability this is a lightweight follow-up revision belonging to the parent ticket owner.',
            ],
            'cognitive_load_impact' => [
                'type' => 'score',
                'prompt' => 'Cognitive complexity impact from 0 (trivial cosmetic) to 4 (major architecture/outage).',
                'criteria' => [
                    '0' => 'Trivial cosmetic edit',
                    '1' => 'Minor isolated change',
                    '2' => 'Standard operational task',
                    '3' => 'Complex debugging or cross-team coordination',
                    '4' => 'High-stress critical outage or major overhaul',
                ],
            ],
            'recommended_domain' => [
                'type' => 'choice',
                'criteria' => [
                    'IT' => 'Engineering, backend, database, server, payment technical issue',
                    'CS' => 'Customer service inquiry, order complaint, voucher',
                    'Operations' => 'Operations coordination, logistics, VIP handling',
                    'Finance' => 'Financial report, invoice, transaction reconciliation',
                    'Creative' => 'UI design, banner, visual assets, catalog',
                ],
            ],
            'recommended_action' => [
                'type' => 'choice',
                'criteria' => [
                    'allow' => 'Assign immediately to preferred member',
                    'throttle_to_digest' => 'Defer non-critical request to morning digest',
                    'reroute_to_peer' => 'Reroute to healthy peer to protect overloaded or focused member',
                    'trip_circuit_breaker' => 'Trip circuit breaker and park/escalate task',
                ],
            ],
            'selected_member_id' => [
                'type' => 'choice',
                'criteria' => $memberCriteria,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $answers
     * @param  array<string, mixed>  $rawResponse
     * @param  array<string, mixed>  $snapshot
     * @param  Collection<int, Member>  $members
     */
    private function parseAnswers(
        array $answers,
        array $rawResponse,
        array $snapshot,
        Collection $members,
    ): JevEvaluationResult {
        $criticalProb = $this->clampProb((float) ($answers['is_critical_blocker']['noul'] ?? 0.25));
        $recoveryProb = $this->clampProb((float) ($answers['violates_recovery_boundary']['noul'] ?? 0.20));
        $stickyProb = $this->clampProb((float) ($answers['is_sticky_revision']['noul'] ?? 0.15));

        $score = (float) ($answers['cognitive_load_impact']['score'] ?? 1.0);
        $cognitiveWeight = max(1, min(5, (int) round($score) + 1));

        $domainChoice = (string) ($answers['recommended_domain']['choice'] ?? 'IT');
        $domain = Department::tryFrom($domainChoice) ?? Department::IT;
        $domainProb = (float) ($answers['recommended_domain']['probabilities'][$domainChoice] ?? 0.5);

        $actionChoice = (string) ($answers['recommended_action']['choice'] ?? 'allow');
        $actionProb = (float) ($answers['recommended_action']['probabilities'][$actionChoice] ?? 0.5);

        $memberChoice = (string) ($answers['selected_member_id']['choice'] ?? 'none');
        $selectedMemberId = null;
        if (str_starts_with($memberChoice, 'member_')) {
            $parsedId = (int) substr($memberChoice, 7);
            if ($members->contains('id', $parsedId)) {
                $selectedMemberId = $parsedId;
            }
        }

        $blockerCertainty = abs($criticalProb - 0.5) * 2;
        $confidence = round(0.5 * $actionProb + 0.3 * $domainProb + 0.2 * $blockerCertainty, 3);

        return new JevEvaluationResult(
            source: DecisionSource::JEV,
            criticalBlockerProb: $criticalProb,
            recoveryViolationProb: $recoveryProb,
            cognitiveWeight: $cognitiveWeight,
            stickyRevisionProb: $stickyProb,
            recommendedDomain: $domain,
            recommendedAction: $actionChoice,
            selectedMemberId: $selectedMemberId,
            confidence: $this->clampProb($confidence),
            rawResponse: $rawResponse,
            stateSnapshot: $snapshot,
        );
    }

    private function clampProb(float $value): float
    {
        return round(max(0.0, min(1.0, $value)), 3);
    }
}
