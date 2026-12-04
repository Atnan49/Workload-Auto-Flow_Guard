<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Workspace;
use App\Services\ChaosSimulatorService;
use App\Services\CircuitBreakerEngine;
use App\Services\DigestReleaseService;
use App\Services\MemberExecutionService;
use App\Services\TelemetryCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

trait HandlesWafGuardEngine
{
    protected function effectiveNowFor(Workspace $workspace): CarbonImmutable
    {
        if (class_exists(TelemetryCalculator::class) && method_exists(TelemetryCalculator::class, 'effectiveNow')) {
            return app(TelemetryCalculator::class)->effectiveNow($workspace);
        }

        $tz = $workspace->timezone ?: 'Asia/Jakarta';
        $now = CarbonImmutable::now($tz);

        if ($workspace->simulated_clock && preg_match('/^(\d{2}):(\d{2})$/', $workspace->simulated_clock, $m)) {
            return $now->setTime((int) $m[1], (int) $m[2], 0);
        }

        return $now;
    }

    protected function isWithinWorkHoursFor(Workspace $workspace, CarbonImmutable $at): bool
    {
        $start = $workspace->work_start ?: '09:00';
        $end = $workspace->work_end ?: '18:00';
        $currentHm = $at->format('H:i');

        return $currentHm >= $start && $currentHm <= $end;
    }

    protected function recomputeMemberTelemetry(Member $member, Workspace $workspace): Member
    {
        if (class_exists(TelemetryCalculator::class) && method_exists(TelemetryCalculator::class, 'recomputeMember')) {
            return app(TelemetryCalculator::class)->recomputeMember($member);
        }

        $now = $this->effectiveNowFor($workspace);
        $activeTickets = Ticket::where('assigned_member_id', $member->id)
            ->whereIn('status', [TicketStatus::ASSIGNED->value, TicketStatus::IN_PROGRESS->value])
            ->get();

        $wipPoints = $activeTickets->sum(fn (Ticket $t) => ((int) $t->cognitive_weight) * 12);
        $hasInProgress = $activeTickets->contains(fn (Ticket $t) => $t->status === TicketStatus::IN_PROGRESS);
        $deepFocusActive = $member->deep_focus_until && $member->deep_focus_until->isFuture();
        $cooldownActive = $member->cooldown_until && $member->cooldown_until->isFuture();
        $trippedActive = $member->circuit_tripped_until && $member->circuit_tripped_until->isFuture();

        $focusBuffer = ($hasInProgress || $deepFocusActive) ? 15 : 0;
        $fatiguePenalty = ((int) $member->late_night_count_48h * 10) + ($cooldownActive ? 20 : 0);
        $load = min(100, $wipPoints + $focusBuffer + $fatiguePenalty);

        $state = match (true) {
            $trippedActive || $load >= $workspace->red_threshold || ($cooldownActive && $load >= 50) => CircuitState::OPEN,
            $load >= $workspace->amber_threshold || $deepFocusActive || $cooldownActive => CircuitState::HALF_OPEN,
            default => CircuitState::CLOSED,
        };

        $member->update([
            'active_load_pct' => $load,
            'circuit_state' => $state,
        ]);

        return $member->fresh();
    }

    protected function routeTicketViaEngine(Ticket $ticket): DecisionLog
    {
        if (class_exists(CircuitBreakerEngine::class) && method_exists(CircuitBreakerEngine::class, 'routeTicket')) {
            return app(CircuitBreakerEngine::class)->routeTicket($ticket);
        }

        $workspace = $ticket->workspace;
        $now = $this->effectiveNowFor($workspace);
        $withinHours = $this->isWithinWorkHoursFor($workspace, $now);

        return DB::transaction(function () use ($ticket, $workspace, $now, $withinHours): DecisionLog {
            $members = Member::where('workspace_id', $workspace->id)
                ->orderBy('active_load_pct')
                ->get();

            $text = mb_strtolower($ticket->title.' '.$ticket->description);
            $isCritical = $ticket->ticket_type === TicketType::INCIDENT
                || str_contains($text, 'down')
                || str_contains($text, 'gagal')
                || str_contains($text, 'pembayaran')
                || str_contains($text, 'kritis')
                || str_contains($text, 'checkout')
                || str_contains($text, '500');

            $targetDept = match (true) {
                str_contains($text, 'laporan') || str_contains($text, 'transaksi') || str_contains($text, 'invoice') || str_contains($text, 'finance') => Department::FINANCE,
                str_contains($text, 'desain') || str_contains($text, 'ui') || str_contains($text, 'banner') || str_contains($text, 'katalog') => Department::CREATIVE,
                str_contains($text, 'komplain') || str_contains($text, 'pesanan') || str_contains($text, 'voucher') => Department::CS,
                str_contains($text, 'operasional') || str_contains($text, 'vip') => Department::OPERATIONS,
                default => Department::IT,
            };

            $preferred = $members->firstWhere('department', $targetDept) ?? $members->first();
            $blockerProb = $isCritical ? 0.890 : 0.210;
            $recoveryProb = $withinHours ? 0.140 : 0.860;
            $stickyProb = $ticket->parent_ticket_id ? 0.820 : 0.150;
            $weight = $isCritical ? 4 : ($ticket->ticket_type === TicketType::REVISION ? 2 : 3);
            $ticket->cognitive_weight = $weight;

            $action = DecisionAction::ALLOW;
            $targetMember = $preferred;
            $protectedMember = null;
            $newStatus = TicketStatus::ASSIGNED;
            $scheduledAt = null;
            $reason = '';

            if (! $withinHours && $blockerProb < 0.65) {
                $action = DecisionAction::THROTTLE;
                $newStatus = TicketStatus::QUEUED_DIGEST;
                $scheduledAt = $now->addDay()->setTimeFromTimeString($workspace->work_start ?: '09:00');
                $protectedMember = $preferred;
                $preferred?->increment('protected_count');
                $reason = "Di luar jam kerja ({$now->format('H:i')} WIB) & non-kritis: ditahan ke Morning Digest {$workspace->work_start} untuk melindungi pemulihan {$preferred?->name}.";
            } elseif (! $withinHours && $blockerProb >= 0.65) {
                $standby = $members->where('is_standby', true)
                    ->where('circuit_state', CircuitState::CLOSED)
                    ->sortBy('active_load_pct')
                    ->first();
                if ($standby) {
                    $action = $standby->id === $preferred?->id ? DecisionAction::ALLOW : DecisionAction::REROUTE;
                    $targetMember = $standby;
                    $protectedMember = $standby->id !== $preferred?->id ? $preferred : null;
                    $protectedMember?->increment('protected_count');
                    $reason = "Insiden kritis di luar jam kerja diarahkan ke {$standby->name} (Standby CLOSED, beban {$standby->active_load_pct}%).";
                } else {
                    $action = DecisionAction::ESCALATE_LEAD;
                    $newStatus = TicketStatus::ESCALATED_LEAD;
                    $targetMember = null;
                    $reason = 'Insiden kritis di luar jam kerja tanpa anggota standby sehat; dieskalasi ke Team Lead.';
                }
            } elseif ($preferred && ($preferred->circuit_state === CircuitState::OPEN || ($preferred->active_load_pct >= $workspace->amber_threshold && $weight >= 3))) {
                $peer = $members->where('id', '!=', $preferred->id)
                    ->where('circuit_state', CircuitState::CLOSED)
                    ->sortBy('active_load_pct')
                    ->first();

                if ($peer) {
                    $action = DecisionAction::REROUTE;
                    $targetMember = $peer;
                    $protectedMember = $preferred;
                    $preferred->increment('protected_count');
                    $reason = "{$preferred->name} berada pada beban {$preferred->active_load_pct}% ({$preferred->circuit_state->value}); Jev mengalihkan ke {$peer->name} ({$peer->active_load_pct}%).";
                } else {
                    $action = DecisionAction::TRIP_CIRCUIT;
                    $newStatus = $isCritical ? TicketStatus::ESCALATED_LEAD : TicketStatus::PARKED_CIRCUIT;
                    $targetMember = null;
                    $protectedMember = $preferred;
                    $preferred->update([
                        'circuit_state' => CircuitState::OPEN,
                        'circuit_tripped_until' => now()->addMinutes($workspace->cooldown_minutes),
                        'cooldown_until' => now()->addMinutes($workspace->cooldown_minutes),
                    ]);
                    $preferred->increment('protected_count');
                    $reason = "Sirkuit {$preferred->name} memutus arus (TRIP_CIRCUIT) karena melewati ambang aman tanpa rekan CLOSED.";
                }
            } else {
                $reason = "Kapasitas {$preferred?->name} ({$preferred?->active_load_pct}%) aman untuk menangani tiket ini.";
            }

            $ticket->update([
                'status' => $newStatus,
                'assigned_member_id' => $targetMember?->id,
                'cognitive_weight' => $weight,
                'scheduled_release_at' => $scheduledAt,
            ]);

            if ($targetMember && $newStatus === TicketStatus::ASSIGNED) {
                $this->recomputeMemberTelemetry($targetMember, $workspace);
            }

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_type' => 'system',
                'actor_name' => 'Jev Gatekeeper (Fallback)',
                'event_type' => 'routed_'.$action->value,
                'metadata' => ['status' => $newStatus->value, 'target_member' => $targetMember?->name],
                'created_at' => now(),
            ]);

            return DecisionLog::create([
                'workspace_id' => $workspace->id,
                'ticket_id' => $ticket->id,
                'decision_source' => DecisionSource::FALLBACK,
                'action' => $action,
                'target_member_id' => $targetMember?->id,
                'protected_member_id' => $protectedMember?->id,
                'critical_blocker_prob' => $blockerProb,
                'recovery_violation_prob' => $recoveryProb,
                'cognitive_impact_score' => $weight * 20,
                'sticky_revision_prob' => $stickyProb,
                'confidence' => 0.895,
                'raw_response' => [
                    'source' => 'deterministic_fallback',
                    'action' => $action->value,
                    'department' => $targetDept->value,
                ],
                'state_snapshot' => [
                    'simulated_clock' => $workspace->simulated_clock,
                    'within_work_hours' => $withinHours,
                    'target_member' => $targetMember?->name,
                    'protected_member' => $protectedMember?->name,
                ],
                'reason_summary' => $reason,
            ]);
        });
    }

    protected function applyOverrideViaEngine(Ticket $ticket, Member $targetMember, ?User $lead, string $reason): DecisionLog
    {
        if (class_exists(CircuitBreakerEngine::class) && method_exists(CircuitBreakerEngine::class, 'applyManualOverride')) {
            return app(CircuitBreakerEngine::class)->applyManualOverride($ticket, $targetMember, $lead, $reason);
        }

        return DB::transaction(function () use ($ticket, $targetMember, $lead, $reason): DecisionLog {
            $workspace = $ticket->workspace;
            $previousMember = $ticket->assignedMember;

            $ticket->update([
                'status' => TicketStatus::ASSIGNED,
                'assigned_member_id' => $targetMember->id,
                'scheduled_release_at' => null,
            ]);

            $this->recomputeMemberTelemetry($targetMember, $workspace);
            if ($previousMember && $previousMember->id !== $targetMember->id) {
                $this->recomputeMemberTelemetry($previousMember, $workspace);
            }

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_type' => 'lead',
                'actor_name' => $lead?->name ?? 'Team Lead',
                'event_type' => 'manual_override',
                'metadata' => ['target' => $targetMember->name, 'reason' => $reason],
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
                'sticky_revision_prob' => 0.100,
                'confidence' => 1.000,
                'raw_response' => ['manual_override' => true, 'target' => $targetMember->name],
                'state_snapshot' => ['override_by' => $lead?->name ?? 'Lead'],
                'reason_summary' => "Manual Override oleh Team Lead ke {$targetMember->name}: {$reason}",
                'overridden_by_user_id' => $lead?->id,
                'override_reason' => $reason,
                'overridden_at' => now(),
            ]);
        });
    }

    protected function releaseDigestIfDue(Workspace $workspace): int
    {
        if (class_exists(DigestReleaseService::class) && method_exists(DigestReleaseService::class, 'releaseDueIfWorkHours')) {
            return app(DigestReleaseService::class)->releaseDueIfWorkHours($workspace);
        }

        $now = $this->effectiveNowFor($workspace);
        if (! $this->isWithinWorkHoursFor($workspace, $now)) {
            return 0;
        }

        $due = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::QUEUED_DIGEST->value, TicketStatus::PARKED_CIRCUIT->value])
            ->whereNotNull('scheduled_release_at')
            ->where('scheduled_release_at', '<=', now())
            ->get();

        foreach ($due as $ticket) {
            $this->routeTicketViaEngine($ticket);
        }

        return $due->count();
    }

    protected function releaseAllDigestNow(Workspace $workspace, ?User $actor = null): int
    {
        if (class_exists(DigestReleaseService::class) && method_exists(DigestReleaseService::class, 'releaseAllNow')) {
            return app(DigestReleaseService::class)->releaseAllNow($workspace, $actor);
        }

        $tickets = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::QUEUED_DIGEST->value, TicketStatus::PARKED_CIRCUIT->value])
            ->get();

        $wasClock = $workspace->simulated_clock;
        if ($wasClock && ! $this->isWithinWorkHoursFor($workspace, $this->effectiveNowFor($workspace))) {
            $workspace->update(['simulated_clock' => $workspace->work_start ?: '09:00']);
        }

        foreach ($tickets as $ticket) {
            $this->routeTicketViaEngine($ticket);
        }

        return $tickets->count();
    }

    protected function runChaosPresetViaEngine(Workspace $workspace, string $presetKey): void
    {
        if (class_exists(ChaosSimulatorService::class) && method_exists(ChaosSimulatorService::class, 'runPreset')) {
            app(ChaosSimulatorService::class)->runPreset($workspace, $presetKey);

            return;
        }

        if ($presetKey === 'night_storm') {
            $workspace->update(['simulated_clock' => '22:30']);
            $t1 = Ticket::create([
                'workspace_id' => $workspace->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => TicketSource::SIMULATOR,
                'ticket_type' => TicketType::INCIDENT,
                'title' => 'Gateway payment 504 timeout di production',
                'description' => 'Pembayaran QRIS dan VA mengalami kegagalan total di jam malam.',
                'reporter_name' => 'Monitoring Alert',
                'status' => TicketStatus::INTAKE,
                'cognitive_weight' => 4,
            ]);
            $t2 = Ticket::create([
                'workspace_id' => $workspace->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => TicketSource::SIMULATOR,
                'ticket_type' => TicketType::REVISION,
                'title' => 'Urgent tolong ganti warna banner promo malam ini',
                'description' => 'Permintaan revisi visual non-kritis dikirim pukul 22:30 WIB.',
                'reporter_name' => 'Tim Marketing',
                'status' => TicketStatus::INTAKE,
                'cognitive_weight' => 1,
            ]);
            $this->routeTicketViaEngine($t1);
            $this->routeTicketViaEngine($t2);
        } elseif ($presetKey === 'daytime_deep_focus') {
            $workspace->update(['simulated_clock' => '10:30']);
            $senior = Member::where('workspace_id', $workspace->id)->where('department', Department::IT)->first();
            if ($senior) {
                $senior->update(['deep_focus_until' => now()->addMinutes(45)]);
                $this->recomputeMemberTelemetry($senior, $workspace);
            }
            $t = Ticket::create([
                'workspace_id' => $workspace->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => TicketSource::SIMULATOR,
                'ticket_type' => TicketType::BUG,
                'title' => 'Bug filter harga di halaman promo web',
                'description' => 'Urutan filter diskon tidak konsisten saat dipilih ulang.',
                'reporter_name' => 'Tim QA',
                'status' => TicketStatus::INTAKE,
                'cognitive_weight' => 3,
            ]);
            $this->routeTicketViaEngine($t);
        } elseif ($presetKey === 'overloaded_revision') {
            $workspace->update(['simulated_clock' => '15:00']);
            $member = Member::where('workspace_id', $workspace->id)->orderByDesc('active_load_pct')->first();
            if ($member) {
                $member->update(['active_load_pct' => 92, 'circuit_state' => CircuitState::OPEN]);
            }
            $t = Ticket::create([
                'workspace_id' => $workspace->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => TicketSource::SIMULATOR,
                'ticket_type' => TicketType::REVISION,
                'title' => 'Revisi struktur skema laporan keuangan Q4',
                'description' => 'Perubahan besar pada rekonsiliasi data akhir kuartal.',
                'reporter_name' => 'Manajemen Operasional',
                'status' => TicketStatus::INTAKE,
                'cognitive_weight' => 4,
            ]);
            $this->routeTicketViaEngine($t);
        } elseif ($presetKey === 'cross_division_vip') {
            $workspace->update(['simulated_clock' => '14:00']);
            $t = Ticket::create([
                'workspace_id' => $workspace->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => TicketSource::CS_DESK,
                'ticket_type' => TicketType::COMPLAINT,
                'title' => 'Komplain mitra VIP: selisih rekonsiliasi invoice korporat',
                'description' => 'Mitra korporat membutuhkan penyesuaian invoice dari tim Finance/Ops.',
                'reporter_name' => 'Mitra Korporat VIP',
                'status' => TicketStatus::INTAKE,
                'cognitive_weight' => 3,
            ]);
            $this->routeTicketViaEngine($t);
        }
    }

    protected function startMemberFocus(Ticket $ticket, Member $member, Workspace $workspace): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'startFocus')) {
            app(MemberExecutionService::class)->startFocus($ticket, $member);

            return;
        }

        $ticket->update([
            'status' => TicketStatus::IN_PROGRESS,
            'started_at' => $ticket->started_at ?? now(),
        ]);

        $member->update([
            'deep_focus_until' => now()->addMinutes(45),
        ]);

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => 'member',
            'actor_name' => $member->name,
            'event_type' => 'focus_started',
            'created_at' => now(),
        ]);

        $this->recomputeMemberTelemetry($member, $workspace);
    }

    protected function requestMemberHelp(Ticket $ticket, Member $member, Workspace $workspace): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'requestHelp')) {
            app(MemberExecutionService::class)->requestHelp($ticket, $member);

            return;
        }

        $peer = Member::where('workspace_id', $workspace->id)
            ->where('id', '!=', $member->id)
            ->where('circuit_state', CircuitState::CLOSED)
            ->orderBy('active_load_pct')
            ->first();

        if ($peer) {
            $ticket->update([
                'status' => TicketStatus::ASSIGNED,
                'assigned_member_id' => $peer->id,
            ]);
            $member->increment('protected_count');

            DecisionLog::create([
                'workspace_id' => $workspace->id,
                'ticket_id' => $ticket->id,
                'decision_source' => DecisionSource::FALLBACK,
                'action' => DecisionAction::REROUTE,
                'target_member_id' => $peer->id,
                'protected_member_id' => $member->id,
                'critical_blocker_prob' => 0.450,
                'recovery_violation_prob' => 0.250,
                'cognitive_impact_score' => ((int) $ticket->cognitive_weight) * 20,
                'sticky_revision_prob' => 0.150,
                'confidence' => 0.910,
                'raw_response' => ['peer_assist' => true],
                'state_snapshot' => ['from' => $member->name, 'to' => $peer->name],
                'reason_summary' => "{$member->name} meminta bantuan rekan; tugas dialihkan ke {$peer->name} ({$peer->circuit_state->value}).",
            ]);

            $this->recomputeMemberTelemetry($peer, $workspace);
        } else {
            $ticket->update([
                'status' => TicketStatus::ESCALATED_LEAD,
                'assigned_member_id' => null,
            ]);

            DecisionLog::create([
                'workspace_id' => $workspace->id,
                'ticket_id' => $ticket->id,
                'decision_source' => DecisionSource::FALLBACK,
                'action' => DecisionAction::ESCALATE_LEAD,
                'protected_member_id' => $member->id,
                'critical_blocker_prob' => 0.700,
                'recovery_violation_prob' => 0.400,
                'cognitive_impact_score' => ((int) $ticket->cognitive_weight) * 20,
                'sticky_revision_prob' => 0.100,
                'confidence' => 0.880,
                'raw_response' => ['escalated_to_lead' => true],
                'state_snapshot' => ['from' => $member->name],
                'reason_summary' => 'Semua rekan sedang padat/tidak sehat; permintaan bantuan dieskalasi ke Team Lead.',
            ]);
        }

        $this->recomputeMemberTelemetry($member, $workspace);
    }

    protected function completeMemberTicket(Ticket $ticket, Member $member, Workspace $workspace, string $note): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'completeTicket')) {
            app(MemberExecutionService::class)->completeTicket($ticket, $member, $note);

            return;
        }

        $ticket->update([
            'status' => TicketStatus::RESOLVED,
            'resolution_note' => $note !== '' ? $note : 'Diselesaikan melalui Focus Workspace.',
            'resolved_at' => now(),
        ]);

        $stillInProgress = Ticket::where('assigned_member_id', $member->id)
            ->where('status', TicketStatus::IN_PROGRESS->value)
            ->exists();

        $updates = [];
        if (! $stillInProgress) {
            $updates['deep_focus_until'] = null;
        }
        $now = $this->effectiveNowFor($workspace);
        if ($ticket->cognitive_weight >= 4 || ! $this->isWithinWorkHoursFor($workspace, $now)) {
            $updates['cooldown_until'] = now()->addMinutes($workspace->cooldown_minutes);
        }
        if ($updates !== []) {
            $member->update($updates);
        }

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => 'member',
            'actor_name' => $member->name,
            'event_type' => 'resolved',
            'metadata' => ['note' => $ticket->resolution_note],
            'created_at' => now(),
        ]);

        $this->recomputeMemberTelemetry($member, $workspace);
    }

    protected function releaseMemberBreakQueue(Member $member, Workspace $workspace): int
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'endFocusAndReleaseBreakQueue')) {
            return app(MemberExecutionService::class)->endFocusAndReleaseBreakQueue($member);
        }

        $member->update(['deep_focus_until' => null]);

        $count = Ticket::where('assigned_member_id', $member->id)
            ->where('status', TicketStatus::QUEUED_BREAK->value)
            ->update(['status' => TicketStatus::ASSIGNED->value]);

        $this->recomputeMemberTelemetry($member, $workspace);

        return $count;
    }
}
