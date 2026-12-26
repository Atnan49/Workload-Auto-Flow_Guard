<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\JevEvaluationResult;
use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\TicketStatus;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CircuitBreakerEngine
{
    public function __construct(
        private readonly TelemetryCalculator $telemetry,
        private readonly JevDecisionService $jev,
        private readonly DeterministicFallbackEvaluator $fallback,
    ) {}

    public function routeTicket(Ticket $ticket, bool $forceDaytime = false): DecisionLog
    {
        $workspace = $ticket->workspace;
        $wallNow = CarbonImmutable::now($workspace->timezone ?: 'Asia/Jakarta');
        $now = $this->telemetry->effectiveNow($workspace);
        if ($forceDaytime && ! $this->isWithinWorkspaceHours($workspace, $now)) {
            $now = $now->setTimeFromTimeString($workspace->work_start ?: '09:00');
        }

        return DB::transaction(function () use ($ticket, $workspace, $now, $wallNow, $forceDaytime): DecisionLog {
            $members = Member::where('workspace_id', $workspace->id)
                ->lockForUpdate()
                ->orderBy('active_load_pct')
                ->get()
                ->map(function (Member $member) use ($wallNow): Member {
                    if ($member->isAvailable() && $this->telemetry->hasExpiredWindows($member, $wallNow)) {
                        return $this->telemetry->recomputeMember($member, $wallNow);
                    }

                    return $member;
                });

            $eval = $this->jev->evaluate($workspace, $ticket, $members, $now);
            $withinWorkspaceHours = $forceDaytime || $this->isWithinWorkspaceHours($workspace, $now);

            $preferred = $this->resolvePreferredMember($members, $eval, $ticket, $withinWorkspaceHours);
            $action = DecisionAction::ALLOW;
            $targetMember = $preferred;
            $protectedMember = null;
            $newStatus = TicketStatus::ASSIGNED;
            $scheduledAt = null;
            $reason = "Kapasitas {$preferred?->name} ({$preferred?->active_load_pct}%) aman untuk menangani tiket ini.";

            $preferredOutsideShift = $preferred !== null && ! $this->telemetry->isWithinWorkHours($workspace, $preferred, $now);
            $anyHealthyInShift = $members->contains(fn (Member $m): bool => $m->isAvailable()
                && $m->circuit_state === CircuitState::CLOSED
                && $this->telemetry->isWithinWorkHours($workspace, $m, $now));

            $normalizedTicketText = $this->fallback->ticketSearchText($ticket);
            $explicitDeferCue = $this->fallback->hasDeferToTomorrowCue($normalizedTicketText);
            $jevActionProb = (float) ($eval->rawResponse['answers']['recommended_action']['probabilities'][$eval->recommendedAction] ?? 0.0);
            $jevConfidentDefer = $eval->source === DecisionSource::JEV
                && $eval->recommendedAction === 'throttle_to_digest'
                && $jevActionProb >= 0.65;
            $shouldDeferDaytime = ! $forceDaytime
                && $withinWorkspaceHours
                && $eval->criticalBlockerProb < 0.45
                && $eval->cognitiveWeight <= 2
                && ($explicitDeferCue || $jevConfidentDefer);

            if ((! $withinWorkspaceHours || ($preferredOutsideShift && ! $anyHealthyInShift && $eval->recoveryViolationProb >= 0.70))
                && $eval->criticalBlockerProb < 0.65) {
                $action = DecisionAction::THROTTLE;
                $newStatus = TicketStatus::QUEUED_DIGEST;
                $targetMember = null;
                $protectedMember = $preferred;
                $scheduledAt = $this->nextWorkStart($workspace, $now);
                $protectedMember?->increment('protected_count');
                $reason = "Bisa besok (di luar jam kerja {$now->format('H:i')} WIB & non-kritis): ditahan ke Morning Digest {$workspace->work_start} WIB untuk melindungi pemulihan {$protectedMember?->name}.";
            } elseif ($shouldDeferDaytime) {
                $action = DecisionAction::THROTTLE;
                $newStatus = TicketStatus::QUEUED_DIGEST;
                $targetMember = null;
                $protectedMember = $preferred;
                $scheduledAt = $this->nextWorkStart($workspace, $now);
                $protectedMember?->increment('protected_count');
                $targetLabel = $preferred !== null ? "{$preferred->name} ({$preferred->role_title})" : 'tim';
                $reason = "Bisa dikerjakan besok (prioritas rendah / non-mendesak): dijadwalkan ke Morning Digest {$workspace->work_start} WIB untuk menjaga fokus {$targetLabel}.";
            } elseif (! $withinWorkspaceHours && $eval->criticalBlockerProb >= 0.65) {
                $standbyPool = $members
                    ->filter(fn (Member $m): bool => $m->isAvailable()
                        && $m->circuit_state === CircuitState::CLOSED
                        && ($m->is_standby || $this->telemetry->isWithinWorkHours($workspace, $m, $now)))
                    ->sortBy('active_load_pct');

                $standby = $standbyPool
                    ->first(fn (Member $m): bool => ($m->active_load_pct + ($eval->cognitiveWeight * 12)) < $workspace->red_threshold);

                if ($standby !== null) {
                    $action = ($preferred !== null && $standby->id === $preferred->id)
                        ? DecisionAction::ALLOW
                        : DecisionAction::REROUTE;
                    $targetMember = $standby;
                    $protectedMember = ($preferred !== null && $standby->id !== $preferred->id) ? $preferred : null;
                    $protectedMember?->increment('protected_count');
                    $reason = "Insiden kritis malam diarahkan ke {$standby->name} (Standby CLOSED).";
                } else {
                    $overloadedStandby = $standbyPool->first();
                    $action = DecisionAction::ESCALATE_LEAD;
                    $newStatus = TicketStatus::ESCALATED_LEAD;
                    $targetMember = null;
                    $protectedMember = $overloadedStandby ?? $preferred;
                    $protectedMember?->increment('protected_count');
                    $reason = $overloadedStandby !== null
                        ? "Standby {$overloadedStandby->name} ({$overloadedStandby->active_load_pct}%) mendekati batas merah; insiden kritis dieskalasi ke Team Lead."
                        : 'Insiden kritis di luar jam kerja tanpa personel standby sehat; dieskalasi ke Team Lead.';
                }
            } elseif (
                $withinWorkspaceHours
                && $ticket->parent_ticket_id !== null
                && $eval->stickyRevisionProb >= 0.65
                && $eval->cognitiveWeight <= 2
                && $ticket->parentTicket?->assignedMember !== null
                && $ticket->parentTicket->assignedMember->isAvailable()
                && $ticket->parentTicket->assignedMember->circuit_state !== CircuitState::OPEN
            ) {
                $owner = $ticket->parentTicket->assignedMember;
                $action = DecisionAction::ALLOW;
                $targetMember = $owner;
                $isDeepFocus = $owner->deep_focus_until !== null && $owner->deep_focus_until->isFuture();
                $newStatus = $isDeepFocus ? TicketStatus::QUEUED_BREAK : TicketStatus::ASSIGNED;
                $reason = $isDeepFocus
                    ? "Revisi ringan milik {$owner->name} ditampung di Next-Break Queue selama Deep Focus."
                    : "Revisi lanjutan diteruskan langsung ke pemilik awal {$owner->name}.";
            } else {
                [$action, $newStatus, $targetMember, $protectedMember, $reason] = $this->routeDaytime(
                    $workspace,
                    $members,
                    $preferred,
                    $eval,
                    $normalizedTicketText,
                );
            }

            $ticket->update([
                'status' => $newStatus,
                'assigned_member_id' => $targetMember?->id,
                'cognitive_weight' => $eval->cognitiveWeight,
                'scheduled_release_at' => $scheduledAt,
            ]);

            if ($targetMember !== null && $newStatus === TicketStatus::ASSIGNED) {
                $this->telemetry->recomputeMember($targetMember, $wallNow);
            }

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_type' => 'system',
                'actor_name' => $eval->source === DecisionSource::JEV ? 'Jev System One' : 'Jev Gatekeeper (Fallback)',
                'event_type' => 'routed_'.$action->value,
                'metadata' => ['status' => $newStatus->value, 'member_id' => $targetMember?->id],
                'created_at' => now(),
            ]);

            return DecisionLog::create([
                'workspace_id' => $workspace->id,
                'ticket_id' => $ticket->id,
                'decision_source' => $eval->source,
                'action' => $action,
                'target_member_id' => $targetMember?->id,
                'protected_member_id' => $protectedMember?->id,
                'critical_blocker_prob' => $eval->criticalBlockerProb,
                'recovery_violation_prob' => $eval->recoveryViolationProb,
                'cognitive_impact_score' => $eval->cognitiveWeight * 20,
                'sticky_revision_prob' => $eval->stickyRevisionProb,
                'confidence' => $eval->confidence,
                'raw_response' => $eval->rawResponse,
                'state_snapshot' => $eval->stateSnapshot,
                'reason_summary' => $reason,
            ]);
        });
    }

    public function applyManualOverride(Ticket $ticket, Member $targetMember, ?User $lead, string $reason): DecisionLog
    {
        $workspace = $ticket->workspace;

        return DB::transaction(function () use ($ticket, $targetMember, $lead, $reason, $workspace): DecisionLog {
            $previousMember = $ticket->assignedMember;

            $ticket->update([
                'status' => TicketStatus::ASSIGNED,
                'assigned_member_id' => $targetMember->id,
                'scheduled_release_at' => null,
            ]);

            $this->telemetry->recomputeMember($targetMember);
            if ($previousMember !== null && $previousMember->id !== $targetMember->id) {
                $this->telemetry->recomputeMember($previousMember);
            }

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_type' => 'lead',
                'actor_name' => $lead?->name ?? 'Team Lead',
                'event_type' => 'manual_override',
                'metadata' => ['target_member_id' => $targetMember->id, 'reason' => $reason],
                'created_at' => now(),
            ]);

            return DecisionLog::create([
                'workspace_id' => $workspace->id,
                'ticket_id' => $ticket->id,
                'decision_source' => DecisionSource::FALLBACK,
                'action' => DecisionAction::ALLOW,
                'target_member_id' => $targetMember->id,
                'protected_member_id' => $previousMember?->id,
                'critical_blocker_prob' => 0.900,
                'recovery_violation_prob' => 0.100,
                'cognitive_impact_score' => ((int) $ticket->cognitive_weight) * 20,
                'sticky_revision_prob' => $ticket->parent_ticket_id !== null ? 0.800 : 0.100,
                'confidence' => 1.000,
                'raw_response' => ['source' => 'manual_override', 'target_member_id' => $targetMember->id],
                'state_snapshot' => ['override' => true, 'target_member' => $targetMember->name],
                'reason_summary' => "Manual Override ke {$targetMember->name}: {$reason}",
                'overridden_by_user_id' => $lead?->id,
                'override_reason' => $reason,
                'overridden_at' => now(),
            ]);
        });
    }

    /**
     * @param  Collection<int, Member>  $members
     * @return array{0: DecisionAction, 1: TicketStatus, 2: ?Member, 3: ?Member, 4: string}
     */
    private function routeDaytime(
        Workspace $workspace,
        Collection $members,
        ?Member $preferred,
        JevEvaluationResult $eval,
        string $normalizedTicketText = '',
    ): array {
        if ($preferred === null) {
            if ($eval->criticalBlockerProb >= 0.65) {
                return [
                    DecisionAction::ESCALATE_LEAD,
                    TicketStatus::ESCALATED_LEAD,
                    null,
                    null,
                    'Tidak ada anggota tersedia (sakit/izin); insiden kritis dieskalasi ke Team Lead.',
                ];
            }

            return [
                DecisionAction::THROTTLE,
                TicketStatus::QUEUED_DIGEST,
                null,
                null,
                'Tidak ada anggota tersedia (sakit/izin); tiket non-kritis ditahan aman ke Morning Digest.',
            ];
        }

        $ticketLoadPoints = $eval->cognitiveWeight * 12;
        $projectedLoad = $preferred->active_load_pct + $ticketLoadPoints;
        $deepFocusOrCooldown = ($preferred->deep_focus_until?->isFuture() ?? false)
            || ($preferred->cooldown_until?->isFuture() ?? false);

        $needsProtection = $preferred->circuit_state === CircuitState::OPEN
            || ($preferred->circuit_state === CircuitState::HALF_OPEN && $deepFocusOrCooldown && $eval->cognitiveWeight >= 3)
            || $projectedLoad >= $workspace->red_threshold;

        if (! $needsProtection) {
            $urgency = $eval->criticalBlockerProb >= 0.65 ? 'Kerjakan sekarang (prioritas tinggi)' : 'Kerjakan hari ini';
            $matched = $normalizedTicketText !== '' ? $this->fallback->matchedReasons($preferred, $normalizedTicketText) : [];
            $fitDetail = $matched !== []
                ? "cocok {$preferred->role_title} ({$preferred->department}: ".implode(', ', $matched).')'
                : "sesuai peran {$preferred->role_title} ({$preferred->department})";

            return [
                DecisionAction::ALLOW,
                TicketStatus::ASSIGNED,
                $preferred,
                null,
                "{$urgency}: {$fitDetail}; kapasitas {$preferred->name} ({$preferred->active_load_pct}%) aman.",
            ];
        }

        $peer = $members
            ->filter(fn (Member $m): bool => $m->id !== $preferred->id
                && $m->isAvailable()
                && strcasecmp($m->department, $preferred->department) === 0
                && $m->circuit_state === CircuitState::CLOSED
                && ($m->active_load_pct + $ticketLoadPoints) < $workspace->red_threshold)
            ->sortBy('active_load_pct')
            ->first();

        $preferred->increment('protected_count');

        if ($peer !== null) {
            return [
                DecisionAction::REROUTE,
                TicketStatus::ASSIGNED,
                $peer,
                $preferred,
                "{$preferred->name} sedang padat/fokus ({$preferred->active_load_pct}%); dialihkan ke {$peer->name} ({$peer->active_load_pct}%).",
            ];
        }

        if ($preferred->circuit_state === CircuitState::OPEN || $projectedLoad >= $workspace->red_threshold) {
            $cooldownUntil = now()->addMinutes($workspace->cooldown_minutes);
            $preferred->update([
                'circuit_tripped_until' => $cooldownUntil,
                'cooldown_until' => $cooldownUntil,
                'circuit_state' => CircuitState::OPEN,
            ]);

            if ($eval->criticalBlockerProb >= 0.65) {
                return [
                    DecisionAction::ESCALATE_LEAD,
                    TicketStatus::ESCALATED_LEAD,
                    null,
                    $preferred,
                    "Sirkuit {$preferred->name} memutus arus otomatis (OPEN); insiden kritis dieskalasi ke Team Lead.",
                ];
            }

            return [
                DecisionAction::TRIP_CIRCUIT,
                TicketStatus::PARKED_CIRCUIT,
                null,
                $preferred,
                "Sirkuit {$preferred->name} memutus arus otomatis (OPEN); tiket non-kritis diparkir aman selama cooldown.",
            ];
        }

        return [
            DecisionAction::ALLOW,
            TicketStatus::ASSIGNED,
            $preferred,
            null,
            "Tidak ada peer CLOSED tersedia di divisi {$preferred->department}; {$preferred->name} ({$preferred->active_load_pct}%) tetap ditugaskan di bawah ambang batas merah.",
        ];
    }

    /**
     * @param  Collection<int, Member>  $members
     */
    private function resolvePreferredMember(
        Collection $members,
        JevEvaluationResult $eval,
        Ticket $ticket,
        bool $withinWorkspaceHours,
    ): ?Member {
        $available = $members->filter(fn (Member $m): bool => $m->isAvailable());
        if ($available->isEmpty()) {
            return null;
        }

        if ($eval->selectedMemberId !== null) {
            $selected = $available->firstWhere('id', $eval->selectedMemberId);
            if ($selected !== null) {
                return $selected;
            }
        }

        return $this->fallback
            ->rankAvailableMembers(
                $available,
                $eval->recommendedDomain,
                $ticket,
                $withinWorkspaceHours,
                $eval->criticalBlockerProb >= 0.65,
            )
            ->first();
    }

    private function isWithinWorkspaceHours(Workspace $workspace, CarbonImmutable $at): bool
    {
        $start = $workspace->work_start ?: '09:00';
        $end = $workspace->work_end ?: '18:00';
        $hm = $at->format('H:i');

        return $start <= $end ? ($hm >= $start && $hm <= $end) : ($hm >= $start || $hm <= $end);
    }

    private function nextWorkStart(Workspace $workspace, CarbonImmutable $now): CarbonImmutable
    {
        $workStart = $workspace->work_start ?: '09:00';
        $candidate = $now->setTimeFromTimeString($workStart);

        if ($now->format('H:i') >= $workStart) {
            $candidate = $candidate->addDay();
        }

        return $candidate;
    }
}
