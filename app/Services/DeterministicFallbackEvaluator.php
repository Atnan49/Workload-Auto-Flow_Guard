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
        $text = mb_strtolower(trim($ticket->title.' '.$ticket->description));

        $hasCosmeticCue = preg_match('/\b(warna|banner|ganti teks|typo|margin|font|icon|spasi)\b/u', $text) === 1;
        $hasBlockerCue = preg_match('/\b(error 500|500|504|timeout|payment|pembayaran|checkout|down|outage|gagal total|kritis|database)\b/u', $text) === 1;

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

        $domain = $this->inferDomain($text, $ticket);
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
                'domain' => $domain->value,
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
                'department' => $member->department->value,
                'active_load_pct' => $member->active_load_pct,
                'circuit_state' => $member->circuit_state->value,
                'availability_status' => ($member->availability_status ?? MemberAvailability::AVAILABLE)->value,
                'is_standby' => $member->is_standby,
            ])->values()->all(),
        ];
    }

    private function inferDomain(string $text, Ticket $ticket): Department
    {
        $hasCreativeCue = preg_match('/\b(desain|ui|banner|katalog|warna|gambar|promo|typo|font|logo|icon|margin)\b/u', $text) === 1;
        $hasTechCue = preg_match('/\b(database|query|sql|api|server|backend|endpoint|error\s*500|500|504|timeout|crash|exception|bug|deploy|cache|redis|checkout|payment\s+gateway)\b/u', $text) === 1;

        return match (true) {
            $hasCreativeCue && ! $hasTechCue => Department::CREATIVE,
            $hasTechCue => Department::IT,
            preg_match('/\b(laporan|transaksi|invoice|finance|rekonsiliasi|keuangan|pajak)\b/u', $text) === 1 => Department::FINANCE,
            preg_match('/\b(komplain|pesanan|voucher|refund|pelanggan|cs)\b/u', $text) === 1 || $ticket->ticket_type === TicketType::COMPLAINT => Department::CS,
            preg_match('/\b(operasional|vip|logistik|pengiriman|mitra)\b/u', $text) === 1 => Department::OPERATIONS,
            default => Department::IT,
        };
    }

    /**
     * @param  Collection<int, Member>  $members
     */
    private function pickPreferredMember(
        Collection $members,
        Department $domain,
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

        if (! $withinWorkHours && $isCritical) {
            return $available
                ->where('is_standby', true)
                ->where('circuit_state', CircuitState::CLOSED)
                ->sortBy(fn (Member $m): array => [$m->active_load_pct, -$this->skillMatchScore($m, $text), $m->id])
                ->first()
                ?? $available
                    ->where('department', $domain)
                    ->sortBy(fn (Member $m): array => [$m->circuit_state === CircuitState::OPEN ? 1 : 0, $m->active_load_pct, -$this->skillMatchScore($m, $text), $m->id])
                    ->first();
        }

        $domainMembers = $available->where('department', $domain);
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

        $opsFallback = $available->where('department', Department::OPERATIONS);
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
        $score = 0;
        foreach ($member->skills ?? [] as $skill) {
            $needle = mb_strtolower(trim((string) $skill));
            if ($needle !== '' && str_contains($text, $needle)) {
                $score++;
            }
        }

        return $score;
    }
}
