<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CircuitState;
use App\Enums\TicketStatus;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class TelemetryCalculator
{
    public function effectiveNow(Workspace $workspace, ?CarbonInterface $overrideNow = null): CarbonImmutable
    {
        $tz = $workspace->timezone ?: 'Asia/Jakarta';
        $base = $overrideNow !== null
            ? CarbonImmutable::instance($overrideNow)->setTimezone($tz)
            : CarbonImmutable::now($tz);

        if ($workspace->simulated_clock && preg_match('/^(\d{2}):(\d{2})$/', $workspace->simulated_clock, $matches)) {
            return $base->setTime((int) $matches[1], (int) $matches[2], 0);
        }

        return $base;
    }

    public function isWithinWorkHours(Workspace $workspace, Member $member, CarbonInterface $at): bool
    {
        $start = $member->shift_start ?: ($workspace->work_start ?: '09:00');
        $end = $member->shift_end ?: ($workspace->work_end ?: '18:00');
        $currentHm = CarbonImmutable::instance($at)
            ->setTimezone($workspace->timezone ?: 'Asia/Jakarta')
            ->format('H:i');

        if ($start <= $end) {
            return $currentHm >= $start && $currentHm <= $end;
        }

        return $currentHm >= $start || $currentHm <= $end;
    }

    public function recomputeMember(Member $member, ?CarbonInterface $at = null): Member
    {
        $workspace = $member->workspace;
        $refTime = $at !== null ? CarbonImmutable::instance($at) : CarbonImmutable::now($workspace->timezone ?: 'Asia/Jakarta');

        $activeTickets = Ticket::where('assigned_member_id', $member->id)
            ->whereIn('status', [TicketStatus::ASSIGNED->value, TicketStatus::IN_PROGRESS->value])
            ->get();

        $wipPoints = $activeTickets->sum(fn (Ticket $ticket): int => ((int) $ticket->cognitive_weight) * 12);
        $hasInProgress = $activeTickets->contains(fn (Ticket $ticket): bool => $ticket->status === TicketStatus::IN_PROGRESS);

        $deepFocusActive = $this->isWindowActive($member->deep_focus_until, $refTime);
        $cooldownActive = $this->isWindowActive($member->cooldown_until, $refTime);
        $trippedActive = $this->isWindowActive($member->circuit_tripped_until, $refTime);

        $focusBuffer = ($hasInProgress || $deepFocusActive) ? 15 : 0;
        $fatiguePenalty = ((int) $member->late_night_count_48h * 10) + ($cooldownActive ? 20 : 0);
        $activeLoadPct = min(100, $wipPoints + $focusBuffer + $fatiguePenalty);

        $circuitState = match (true) {
            ! $member->isAvailable() || $trippedActive || $activeLoadPct >= $workspace->red_threshold || ($cooldownActive && $activeLoadPct >= 50) => CircuitState::OPEN,
            $activeLoadPct >= $workspace->amber_threshold || $deepFocusActive || $cooldownActive => CircuitState::HALF_OPEN,
            default => CircuitState::CLOSED,
        };

        $member->update([
            'active_load_pct' => $activeLoadPct,
            'circuit_state' => $circuitState,
        ]);

        return $member->fresh();
    }

    private function isWindowActive(?CarbonInterface $until, CarbonImmutable $refTime): bool
    {
        return $until !== null && CarbonImmutable::instance($until)->greaterThan($refTime);
    }
}
