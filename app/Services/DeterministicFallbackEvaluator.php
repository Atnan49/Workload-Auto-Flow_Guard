<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\JevEvaluationResult;
use App\Enums\CircuitState;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\MemberAvailability;
use App\Enums\TicketType;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DeterministicFallbackEvaluator
{
    /**
     * @param  Collection<int, Member>  $members
     */
    public function evaluate(
        Workspace $workspace,
        Ticket $ticket,
        Collection $members,
        CarbonInterface $at,
        bool $withinWorkHours,
    ): JevEvaluationResult {
        $text = $this->ticketSearchText($ticket);

        $hasCosmeticCue = preg_match('/\b(warna|banner|ganti teks|typo|margin|font|icon|spasi)\b/u', $text) === 1;
        $hasBlockerCue = preg_match('/\b(error 500|500|504|timeout|payment|pembayaran|checkout|down|outage|gagal total|kritis|database|darurat|emergency|gawat|terhenti|stok habis|kasir mati|batal kontrak)\b/u', $text) === 1;

        $isCritical = ! $hasCosmeticCue && (
            $ticket->ticket_type === TicketType::INCIDENT
            || $hasBlockerCue
            || ($ticket->ticket_type === TicketType::COMPLAINT && str_contains($text, 'vip'))
        );

        $criticalProb = match (true) {
            $isCritical => 0.910,
            $hasCosmeticCue => 0.120,
            $ticket->ticket_type === TicketType::BUG => 0.420,
            default => 0.240,
        };

        $domain = $this->inferDomain($text, $ticket, $members);
        $stickyProb = $ticket->parent_ticket_id !== null
            ? 0.880
            : ($ticket->ticket_type === TicketType::REVISION ? 0.680 : 0.140);

        $weight = match (true) {
            $isCritical => 4,
            $hasCosmeticCue => 1,
            $ticket->ticket_type === TicketType::REVISION => 2,
            $ticket->ticket_type === TicketType::BUG => 3,
            default => 2,
        };

        $recoveryProb = $withinWorkHours ? 0.140 : ($isCritical ? 0.720 : 0.890);

        $preferred = $this->pickPreferredMember($members, $domain, $ticket, $withinWorkHours, $isCritical, $text);

        $recommendedAction = match (true) {
            ! $withinWorkHours && $criticalProb < 0.65 => 'throttle_to_digest',
            $preferred === null => 'trip_circuit_breaker',
            $preferred->circuit_state === CircuitState::OPEN => 'reroute_to_peer',
            default => 'allow',
        };

        $confidence = round(0.5 * 0.84 + 0.3 * 0.82 + 0.2 * (abs($criticalProb - 0.5) * 2), 3);

        return new JevEvaluationResult(
            source: DecisionSource::FALLBACK,
            criticalBlockerProb: $criticalProb,
            recoveryViolationProb: $recoveryProb,
            cognitiveWeight: $weight,
            stickyRevisionProb: $stickyProb,
            recommendedDomain: $domain,
            recommendedAction: $recommendedAction,
            selectedMemberId: $preferred?->id,
            confidence: $confidence,
            rawResponse: [
                'provider' => 'deterministic_fallback',
                'within_work_hours' => $withinWorkHours,
                'action' => $recommendedAction,
                'domain' => $domain,
            ],
            stateSnapshot: $this->buildSnapshot($workspace, $ticket, $members, $at, $withinWorkHours),
        );
    }

    /**
     * @param  Collection<int, Member>  $members
     * @return array<string, mixed>
     */
    public function buildSnapshot(
        Workspace $workspace,
        Ticket $ticket,
        Collection $members,
        CarbonInterface $at,
        bool $withinWorkHours,
    ): array {
        return [
            'workspace_slug' => $workspace->slug,
            'effective_time' => $at->format('Y-m-d H:i'),
            'simulated_clock' => $workspace->simulated_clock,
            'within_work_hours' => $withinWorkHours,
            'ticket_type' => $ticket->ticket_type->value,
            'parent_ticket_id' => $ticket->parent_ticket_id,
            'members' => $members->map(fn (Member $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'department' => $member->department,
                'active_load_pct' => $member->active_load_pct,
                'circuit_state' => $member->circuit_state->value,
                'availability_status' => ($member->availability_status ?? MemberAvailability::AVAILABLE)->value,
                'is_standby' => $member->is_standby,
            ])->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, Member>  $members
     */
    private function inferDomain(string $text, Ticket $ticket, Collection $members): string
    {
        $grouped = $members->groupBy('department');
        $presetDomain = $this->inferPresetDomain($text, $ticket);

        if ($grouped->isEmpty()) {
            return $presetDomain;
        }

        $bestDept = null;
        $bestScore = 0;

        foreach ($grouped as $dept => $deptMembers) {
            $deptName = trim((string) $dept);
            if ($deptName === '') {
                continue;
            }

            $score = 0;
            $deptLower = mb_strtolower($deptName);
            if (mb_strlen($deptLower) >= 2 && preg_match('/\b'.preg_quote($deptLower, '/').'\b/u', $text) === 1) {
                $score += 5;
            }

            $matchedSkills = [];
            $matchedRoleWords = [];

            foreach ($deptMembers as $member) {
                foreach ($member->skills ?? [] as $skill) {
                    $needle = $this->normalizePhrase((string) $skill);
                    if ($needle !== '' && ! isset($matchedSkills[$needle]) && $this->matchesSkill($text, $needle)) {
                        $matchedSkills[$needle] = true;
                        $score += 3;
                    }
                }

                foreach (preg_split('/[\s\/,\-_]+/u', mb_strtolower((string) $member->role_title)) ?: [] as $word) {
                    if (mb_strlen($word) >= 4 && ! isset($matchedRoleWords[$word]) && str_contains($text, $word)) {
                        $matchedRoleWords[$word] = true;
                        $score += 2;
                    }
                }
            }

            if ($presetDomain !== '' && strcasecmp($deptName, $presetDomain) === 0) {
                $score += 4;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestDept = $deptName;
            }
        }

        if ($bestDept !== null && $bestScore > 0) {
            return $bestDept;
        }

        // If no workspace category matched by keywords/skills, prefer preset if present, else Operations, else first member category.
        foreach ($grouped->keys() as $dept) {
            if (strcasecmp((string) $dept, $presetDomain) === 0) {
                return (string) $dept;
            }
        }

        foreach ($grouped->keys() as $dept) {
            if (strcasecmp((string) $dept, Department::OPERATIONS->value) === 0) {
                return (string) $dept;
            }
        }

        return (string) $grouped->keys()->first();
    }

    private function inferPresetDomain(string $text, Ticket $ticket): string
    {
        $hasCreativeCue = preg_match('/\b(desain|ui|banner|katalog|warna|gambar|promo|typo|font|logo|icon|margin)\b/u', $text) === 1;
        $hasTechCue = preg_match('/\b(database|query|sql|api|server|backend|endpoint|error\s*500|500|504|timeout|crash|exception|bug|deploy|cache|redis|checkout|payment\s+gateway)\b/u', $text) === 1;

        return match (true) {
            $hasCreativeCue && ! $hasTechCue => Department::CREATIVE->value,
            $hasTechCue => Department::IT->value,
            preg_match('/\b(laporan|transaksi|invoice|finance|rekonsiliasi|keuangan|pajak)\b/u', $text) === 1 => Department::FINANCE->value,
            preg_match('/\b(komplain|pesanan|voucher|refund|pelanggan|cs)\b/u', $text) === 1 || $ticket->ticket_type === TicketType::COMPLAINT => Department::CS->value,
            preg_match('/\b(operasional|vip|logistik|pengiriman|mitra)\b/u', $text) === 1 => Department::OPERATIONS->value,
            default => '',
        };
    }

    public function ticketSearchText(Ticket $ticket): string
    {
        return $this->normalizePhrase($ticket->title.' '.$ticket->description);
    }

    public function memberRelevanceScore(Member $member, string $normalizedText): int
    {
        $score = 0;

        $deptLower = $this->normalizePhrase((string) $member->department);
        if (mb_strlen($deptLower) >= 2 && preg_match('/\b'.preg_quote($deptLower, '/').'\b/u', $normalizedText) === 1) {
            $score += 3;
        }

        foreach ($member->skills ?? [] as $skill) {
            $needle = $this->normalizePhrase((string) $skill);
            if ($needle !== '' && $this->matchesSkill($normalizedText, $needle)) {
                $score += 4;
            }
        }

        foreach (preg_split('/[\s\/,\-_]+/u', $this->normalizePhrase((string) $member->role_title)) ?: [] as $word) {
            if (mb_strlen($word) >= 4 && str_contains($normalizedText, $word)) {
                $score += 2;
            }
        }

        return $score;
    }

    /**
     * Rank available members by combining domain/skill/role relevance, optional AI probabilities,
     * daytime non-standby preference, circuit health, and current load.
     *
     * @param  Collection<int, Member>  $members
     * @param  array<string, float|int>  $aiMemberProbs
     * @return Collection<int, Member>
     */
    public function rankAvailableMembers(
        Collection $members,
        string $preferredDomain,
        Ticket $ticket,
        bool $withinWorkHours,
        bool $isCritical,
        array $aiMemberProbs = [],
    ): Collection {
        $available = $members->filter(fn (Member $m): bool => $m->isAvailable());
        if ($available->isEmpty()) {
            return collect();
        }

        $text = $this->ticketSearchText($ticket);

        if (! $withinWorkHours && $isCritical) {
            return $available
                ->sortBy(fn (Member $m): array => [
                    $m->is_standby && $m->circuit_state === CircuitState::CLOSED ? 0 : 1,
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    $m->active_load_pct,
                    -$this->memberRelevanceScore($m, $text),
                    -(float) ($aiMemberProbs['member_'.$m->id] ?? 0.0),
                    $m->id,
                ])
                ->values();
        }

        return $available
            ->sortBy(function (Member $m) use ($preferredDomain, $text, $withinWorkHours, $aiMemberProbs): array {
                $relevance = $this->memberRelevanceScore($m, $text);
                $domainBonus = ($preferredDomain !== '' && strcasecmp($m->department, $preferredDomain) === 0) ? 4.0 : 0.0;
                $aiBonus = ((float) ($aiMemberProbs['member_'.$m->id] ?? 0.0)) * 6.0;
                $standbyPenalty = ($withinWorkHours && $m->is_standby) ? -3.5 : 0.0;
                $loadPenalty = -($m->active_load_pct / 40.0);
                $totalScore = $relevance + $domainBonus + $aiBonus + $standbyPenalty + $loadPenalty;

                return [
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    -round($totalScore, 4),
                    $m->active_load_pct,
                    $m->is_standby ? 1 : 0,
                    $m->id,
                ];
            })
            ->values();
    }

    /**
     * @param  Collection<int, Member>  $members
     */
    private function pickPreferredMember(
        Collection $members,
        string $domain,
        Ticket $ticket,
        bool $withinWorkHours,
        bool $isCritical,
        string $text,
    ): ?Member {
        if ($ticket->parentTicket?->assignedMember && $ticket->parentTicket->assignedMember->isAvailable()) {
            return $ticket->parentTicket->assignedMember;
        }

        $available = $members->filter(fn (Member $m): bool => $m->isAvailable());
        if ($available->isEmpty()) {
            return null;
        }

        $matchesDomain = fn (Member $m): bool => strcasecmp($m->department, $domain) === 0;

        if (! $withinWorkHours && $isCritical) {
            return $available
                ->where('is_standby', true)
                ->where('circuit_state', CircuitState::CLOSED)
                ->sortBy(fn (Member $m): array => [$m->active_load_pct, -$this->skillMatchScore($m, $text), $m->id])
                ->first()
                ?? $available
                    ->filter($matchesDomain)
                    ->sortBy(fn (Member $m): array => [$m->circuit_state === CircuitState::OPEN ? 1 : 0, $m->active_load_pct, -$this->skillMatchScore($m, $text), $m->id])
                    ->first();
        }

        $domainMembers = $available->filter($matchesDomain);
        if ($domainMembers->isNotEmpty()) {
            return $domainMembers
                ->sortBy(fn (Member $m): array => [
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    -$this->skillMatchScore($m, $text),
                    $m->active_load_pct,
                    $m->is_standby ? 1 : 0,
                    $m->id,
                ])
                ->first();
        }

        $opsFallback = $available->filter(fn (Member $m): bool => strcasecmp($m->department, Department::OPERATIONS->value) === 0);
        if ($opsFallback->isNotEmpty()) {
            return $opsFallback
                ->sortBy(fn (Member $m): array => [
                    $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                    $m->active_load_pct,
                    $m->id,
                ])
                ->first();
        }

        return $available
            ->sortBy(fn (Member $m): array => [
                $m->circuit_state === CircuitState::OPEN ? 1 : 0,
                -$this->skillMatchScore($m, $text),
                $m->active_load_pct,
                $m->id,
            ])
            ->first();
    }

    private function skillMatchScore(Member $member, string $text): int
    {
        return $this->memberRelevanceScore($member, $text);
    }

    private function normalizePhrase(string $value): string
    {
        $normalized = preg_replace('/[_\-\s]+/u', ' ', mb_strtolower(trim($value)));

        return trim((string) $normalized);
    }

    private function matchesSkill(string $normalizedText, string $normalizedSkill): bool
    {
        if (str_contains($normalizedText, $normalizedSkill)) {
            return true;
        }

        $tokens = array_values(array_filter(
            explode(' ', $normalizedSkill),
            fn (string $tok): bool => mb_strlen($tok) >= 4
        ));

        if (count($tokens) >= 2) {
            foreach ($tokens as $tok) {
                if (! str_contains($normalizedText, $tok)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }
}
