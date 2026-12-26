<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\JevEvaluationResult;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\MemberAvailability;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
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
                    'state' => $this->formatStateText($workspace, $ticket, $members, $at, $withinWorkHours),
                    'questions' => $this->buildQuestions($members),
                ]);

            if (! $response->successful()) {
                Log::warning('Jev System One request unsuccessful; falling back cleanly.', [
                    'status' => $response->status(),
                ]);

                return $this->fallback->evaluate($workspace, $ticket, $members, $at, $withinWorkHours);
            }

            $json = $response->json();
            if (! is_array($json) || ! isset($json['answers']) || ! is_array($json['answers'])) {
                Log::warning('Jev System One response missing answers payload; falling back cleanly.');

                return $this->fallback->evaluate($workspace, $ticket, $members, $at, $withinWorkHours);
            }

            return $this->parseAnswers($json['answers'], $json, $snapshot, $members, $ticket, $withinWorkHours);
        } catch (Throwable $e) {
            Log::warning('Jev System One exception; falling back cleanly.', [
                'error' => $e->getMessage(),
            ]);

            return $this->fallback->evaluate($workspace, $ticket, $members, $at, $withinWorkHours);
        }
    }

    /**
     * @param  Collection<int, Member>  $members
     */
    private function formatStateText(
        Workspace $workspace,
        Ticket $ticket,
        Collection $members,
        CarbonInterface $at,
        bool $withinWorkHours,
    ): string {
        $memberLines = $members->map(function (Member $member): string {
            $skills = implode(', ', $member->skills ?? []);
            $standby = $member->is_standby ? 'standby=yes' : 'standby=no';
            $focus = $member->deep_focus_until?->isFuture() ? 'deep_focus=active' : 'deep_focus=no';
            $availability = ($member->availability_status ?? MemberAvailability::AVAILABLE)->value;

            return "- member_{$member->id} ({$member->name}): role={$member->role_title}, dept={$member->department}, availability={$availability}, load={$member->active_load_pct}%, circuit={$member->circuit_state->value}, {$standby}, {$focus}, skills=[{$skills}]";
        })->implode("\n");

        $workStatus = $withinWorkHours ? 'inside work hours' : 'after-hours / recovery period';
        $parentOwner = $ticket->parentTicket?->assigned_member_id
            ? "member_{$ticket->parentTicket->assigned_member_id}"
            : 'none';

        return implode("\n", [
            "Workspace: {$workspace->name} ({$workspace->slug})",
            "Clock: {$at->format('H:i')} ({$workStatus}; work hours {$workspace->work_start}-{$workspace->work_end})",
            "Ticket Type: {$ticket->ticket_type->value} | Parent Owner: {$parentOwner}",
            "Ticket Title: {$ticket->title}",
            "Ticket Description: {$ticket->description}",
            "Candidate Members:\n{$memberLines}",
        ]);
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
        $memberCriteria = [];
        foreach ($members as $member) {
            if (! $member->isAvailable()) {
                continue;
            }
            $skills = implode(', ', $member->skills ?? []);
            $shiftType = $member->is_standby ? 'standby backup' : 'regular shift';
            $memberCriteria['member_'.$member->id] = "{$member->name} - {$member->role_title} ({$member->department}, {$shiftType}, load {$member->active_load_pct}%, state {$member->circuit_state->value}, skills: {$skills})";
        }
        if ($memberCriteria === []) {
            $memberCriteria['none'] = 'No available member; hold or escalate';
        }

        $domainCriteria = $this->buildDomainCriteria($members);

        return [
            'is_critical_blocker' => [
                'type' => 'noul',
                'instructions' => 'Must this task be worked on RIGHT NOW (urgent outage, payment/data failure, blocked users, emergency), or can it safely wait without blocking operations?',
                'criteria' => [
                    'true' => 'Must handle now: production outage, payment/checkout failure, data not saving, 500/504 error, halted operations/supply, urgent emergency, or VIP blocker',
                    'false' => 'Can wait or routine: cosmetic UI/copy edit, requests saying "bisa besok" / "tidak mendesak" / "tidak buru-buru", routine inquiry, or low-priority polish',
                ],
            ],
            'violates_recovery_boundary' => [
                'type' => 'noul',
                'instructions' => 'Would routing this task immediately disrupt after-hours employee recovery or active deep focus?',
                'criteria' => [
                    'true' => 'Arrives during after-hours / recovery period or targets a member currently in deep focus',
                    'false' => 'Arrives during normal work hours for an available member',
                ],
            ],
            'is_sticky_revision' => [
                'type' => 'noul',
                'instructions' => 'Is this a lightweight follow-up revision best handled by the parent ticket owner?',
                'criteria' => [
                    'true' => 'Follow-up tweak or minor revision tied to a parent ticket',
                    'false' => 'Standalone incident, bug, or new unrelated request',
                ],
            ],
            'cognitive_load_impact' => [
                'type' => 'score',
                'instructions' => 'Rate cognitive complexity impact from trivial cosmetic change (lowest) to major urgent incident (highest).',
                'criteria' => [
                    'Trivial cosmetic edit',
                    'Minor isolated change',
                    'Standard operational task',
                    'Complex debugging or cross-team coordination',
                    'High-stress critical outage or major emergency',
                ],
            ],
            'recommended_domain' => [
                'type' => 'choice',
                'instructions' => 'Which workspace division or team category should handle this request?',
                'criteria' => $domainCriteria,
            ],
            'recommended_action' => [
                'type' => 'choice',
                'instructions' => 'Should this job be handled now, deferred to tomorrow morning digest, rerouted to a healthy peer, or tripped?',
                'criteria' => [
                    'allow' => 'Work on it now and assign immediately to the best matching available member',
                    'throttle_to_digest' => 'Can wait until tomorrow: defer non-critical, cosmetic, or explicitly deferrable ("bisa besok" / "tidak mendesak") task to morning digest',
                    'reroute_to_peer' => 'Reroute to healthy peer in the matching specialization to protect overloaded or focused member',
                    'trip_circuit_breaker' => 'Trip circuit breaker and park/escalate task because matching capacity is full',
                ],
            ],
            'selected_member_id' => [
                'type' => 'choice',
                'instructions' => 'Which available member is the exact specialist for this job (e.g., UI/layout/mobile/buttons -> Frontend; API/database/server/payment -> Backend; poster/banner/assets -> Design/Creative; complaints/orders -> CS; or matching custom division)? Prefer regular-shift members over standby backup during work hours.',
                'criteria' => $memberCriteria,
            ],
        ];
    }

    /**
     * @param  Collection<int, Member>  $members
     * @return array<string, string>
     */
    private function buildDomainCriteria(Collection $members): array
    {
        $presetDescriptions = [
            'IT' => 'Engineering, backend, database, server, payment technical issue',
            'CS' => 'Customer service inquiry, order complaint, voucher, refund',
            'Operations' => 'Operations coordination, logistics, VIP handling, general triage',
            'Finance' => 'Financial report, invoice, transaction reconciliation, tax',
            'Creative' => 'UI design, banner, visual assets, catalog, promo media',
        ];

        $grouped = $members->groupBy('department');
        if ($grouped->isEmpty()) {
            return $presetDescriptions;
        }

        $criteria = [];
        foreach ($grouped as $dept => $deptMembers) {
            $deptName = trim((string) $dept);
            if ($deptName === '') {
                continue;
            }

            $roles = $deptMembers->pluck('role_title')->filter()->unique()->take(4)->implode(', ');
            $skills = $deptMembers->flatMap(fn (Member $m): array => $m->skills ?? [])->filter()->unique()->take(8)->implode(', ');
            $parts = [];
            if (isset($presetDescriptions[$deptName])) {
                $parts[] = $presetDescriptions[$deptName];
            }
            if ($roles !== '') {
                $parts[] = "Roles: {$roles}";
            }
            if ($skills !== '') {
                $parts[] = "Skills: {$skills}";
            }

            $criteria[$deptName] = $parts !== [] ? implode(' | ', $parts) : "Team category {$deptName}";
        }

        return $criteria !== [] ? $criteria : $presetDescriptions;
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
        Ticket $ticket,
        bool $withinWorkHours,
    ): JevEvaluationResult {
        $criticalProb = $this->clampProb((float) ($answers['is_critical_blocker']['noul'] ?? 0.25));
        $recoveryProb = $this->clampProb((float) ($answers['violates_recovery_boundary']['noul'] ?? 0.20));
        $stickyProb = $this->clampProb((float) ($answers['is_sticky_revision']['noul'] ?? 0.15));

        $score = (float) ($answers['cognitive_load_impact']['score'] ?? 1.0);
        $cognitiveWeight = max(1, min(5, (int) round($score) + 1));

        $existingDepts = $members->pluck('department')->filter()->unique()->values()->all();
        $defaultDept = $existingDepts[0] ?? Department::OPERATIONS->value;
        $domainChoice = trim((string) ($answers['recommended_domain']['choice'] ?? $defaultDept));
        $domainProbs = is_array($answers['recommended_domain']['probabilities'] ?? null)
            ? $answers['recommended_domain']['probabilities']
            : [];
        $domain = $this->resolveExistingDomain($domainChoice, $domainProbs, $existingDepts, $defaultDept);
        $domainProb = (float) ($domainProbs[$domain] ?? $domainProbs[$domainChoice] ?? 0.5);

        $actionChoice = (string) ($answers['recommended_action']['choice'] ?? 'allow');
        $actionProb = (float) ($answers['recommended_action']['probabilities'][$actionChoice] ?? 0.5);

        $memberChoice = (string) ($answers['selected_member_id']['choice'] ?? 'none');
        $memberProbs = is_array($answers['selected_member_id']['probabilities'] ?? null)
            ? $answers['selected_member_id']['probabilities']
            : [];
        $selectedMember = $this->resolveSelectedMember(
            $members,
            $memberChoice,
            $memberProbs,
            $domain,
            $ticket,
            $withinWorkHours,
            $criticalProb >= 0.65,
        );
        $selectedMemberId = $selectedMember?->id;

        if ($selectedMember !== null && $domainProb < 0.55) {
            $domain = $selectedMember->department;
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

    /**
     * @param  array<string, mixed>  $domainProbs
     * @param  array<int, string>  $existingDepts
     */
    private function resolveExistingDomain(
        string $domainChoice,
        array $domainProbs,
        array $existingDepts,
        string $defaultDept,
    ): string {
        foreach ($existingDepts as $dept) {
            if (strcasecmp($dept, $domainChoice) === 0) {
                return $dept;
            }
        }

        $bestDept = null;
        $bestProb = -1.0;
        foreach ($domainProbs as $candidate => $prob) {
            foreach ($existingDepts as $dept) {
                if (strcasecmp($dept, (string) $candidate) === 0 && (float) $prob > $bestProb) {
                    $bestProb = (float) $prob;
                    $bestDept = $dept;
                }
            }
        }

        if ($bestDept !== null && $bestProb > 0.0) {
            return $bestDept;
        }

        return Department::normalize($domainChoice !== '' ? $domainChoice : $defaultDept, $existingDepts);
    }

    /**
     * @param  Collection<int, Member>  $members
     * @param  array<string, mixed>  $memberProbs
     */
    private function resolveSelectedMember(
        Collection $members,
        string $memberChoice,
        array $memberProbs,
        string $domain,
        Ticket $ticket,
        bool $withinWorkHours,
        bool $isCritical,
    ): ?Member {
        $available = $members->filter(fn (Member $m): bool => $m->isAvailable());
        if ($available->isEmpty()) {
            return null;
        }

        if (str_starts_with($memberChoice, 'member_')) {
            $parsedId = (int) substr($memberChoice, 7);
            $matched = $available->firstWhere('id', $parsedId);
            $choiceProb = (float) ($memberProbs[$memberChoice] ?? 0.5);

            if ($matched !== null) {
                $isDaytimeStandbyMistake = $withinWorkHours
                    && $matched->is_standby
                    && $available->contains(fn (Member $m): bool => ! $m->is_standby
                        && strcasecmp($m->department, $matched->department) === 0
                        && $m->circuit_state !== \App\Enums\CircuitState::OPEN);

                $contradictsDomain = $domain !== ''
                    && strcasecmp($matched->department, $domain) !== 0
                    && $this->fallback->memberRelevanceScore($matched, $this->fallback->ticketSearchText($ticket)) === 0
                    && $available->contains(fn (Member $m): bool => strcasecmp($m->department, $domain) === 0);

                if ($choiceProb >= 0.55 && ! $isDaytimeStandbyMistake && ! $contradictsDomain) {
                    return $matched;
                }
            }
        }

        $numericProbs = [];
        foreach ($memberProbs as $key => $val) {
            if (str_starts_with((string) $key, 'member_')) {
                $numericProbs[(string) $key] = (float) $val;
            }
        }

        return $this->fallback
            ->rankAvailableMembers($available, $domain, $ticket, $withinWorkHours, $isCritical, $numericProbs)
            ->first();
    }

    private function clampProb(float $value): float
    {
        return round(max(0.0, min(1.0, $value)), 3);
    }
}
