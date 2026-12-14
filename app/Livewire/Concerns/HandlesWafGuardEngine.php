<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use App\Services\CircuitBreakerEngine;
use App\Services\DigestReleaseService;
use App\Services\MemberExecutionService;
use App\Services\TelemetryCalculator;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Bridge trait delegating Livewire UI actions to backend services (app/Services/*).
 *
 * shortcut: guards against stub services until feat/backend-engine (Atnan) is merged.
 */
trait HandlesWafGuardEngine
{
    protected function effectiveNowFor(Workspace $workspace): CarbonImmutable
    {
        if (class_exists(TelemetryCalculator::class) && method_exists(TelemetryCalculator::class, 'effectiveNow')) {
            return app(TelemetryCalculator::class)->effectiveNow($workspace);
        }

        return CarbonImmutable::now($workspace->timezone ?: 'Asia/Jakarta');
    }

    protected function isWithinWorkHoursFor(Workspace $workspace, CarbonImmutable $at): bool
    {
        $start = $workspace->work_start ?: '09:00';
        $end = $workspace->work_end ?: '18:00';
        $hm = $at->format('H:i');

        return $start <= $end ? ($hm >= $start && $hm <= $end) : ($hm >= $start || $hm <= $end);
    }

    protected function recomputeMemberTelemetry(Member $member, Workspace $workspace): Member
    {
        if (class_exists(TelemetryCalculator::class) && method_exists(TelemetryCalculator::class, 'recomputeMember')) {
            return app(TelemetryCalculator::class)->recomputeMember($member);
        }

        return $member;
    }

    protected function routeTicketViaEngine(Ticket $ticket): DecisionLog
    {
        if (class_exists(CircuitBreakerEngine::class) && method_exists(CircuitBreakerEngine::class, 'routeTicket')) {
            return app(CircuitBreakerEngine::class)->routeTicket($ticket);
        }

        throw new RuntimeException('CircuitBreakerEngine service belum tersedia.');
    }

    protected function applyOverrideViaEngine(Ticket $ticket, Member $targetMember, ?User $lead, string $reason): DecisionLog
    {
        if (class_exists(CircuitBreakerEngine::class) && method_exists(CircuitBreakerEngine::class, 'applyManualOverride')) {
            return app(CircuitBreakerEngine::class)->applyManualOverride($ticket, $targetMember, $lead, $reason);
        }

        throw new RuntimeException('CircuitBreakerEngine::applyManualOverride belum tersedia.');
    }

    protected function releaseDigestIfDue(Workspace $workspace): int
    {
        if (class_exists(DigestReleaseService::class) && method_exists(DigestReleaseService::class, 'releaseDueIfWorkHours')) {
            return app(DigestReleaseService::class)->releaseDueIfWorkHours($workspace);
        }

        return 0;
    }

    protected function releaseAllDigestNow(Workspace $workspace, ?User $actor = null): int
    {
        if (class_exists(DigestReleaseService::class) && method_exists(DigestReleaseService::class, 'releaseAllNow')) {
            return app(DigestReleaseService::class)->releaseAllNow($workspace, $actor);
        }

        return 0;
    }

    protected function startMemberFocus(Ticket $ticket, Member $member, Workspace $workspace): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'startFocus')) {
            app(MemberExecutionService::class)->startFocus($ticket, $member);
        }
    }

    protected function requestMemberHelp(Ticket $ticket, Member $member, Workspace $workspace): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'requestHelp')) {
            app(MemberExecutionService::class)->requestHelp($ticket, $member);
        }
    }

    protected function completeMemberTicket(Ticket $ticket, Member $member, Workspace $workspace, string $note): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'completeTicket')) {
            app(MemberExecutionService::class)->completeTicket($ticket, $member, $note);
        }
    }

    protected function releaseMemberBreakQueue(Member $member, Workspace $workspace): int
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'endFocusAndReleaseBreakQueue')) {
            return app(MemberExecutionService::class)->endFocusAndReleaseBreakQueue($member);
        }

        return 0;
    }
}
