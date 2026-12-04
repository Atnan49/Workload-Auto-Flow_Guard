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

/**
 * Bridge trait connecting Livewire UI actions to app/Services/*.
 *
 * shortcut: temporary local fallback for Atnan stub services, remove fallback branches once feat/backend-engine merges.
 */
trait HandlesWafGuardEngine
{
    protected function effectiveNowFor(Workspace $workspace): CarbonImmutable
    {
        if (class_exists(TelemetryCalculator::class) && method_exists(TelemetryCalculator::class, 'effectiveNow')) {
            return app(TelemetryCalculator::class)->effectiveNow($workspace);
        }

        $now = CarbonImmutable::now($workspace->timezone ?: 'Asia/Jakarta');

        if ($workspace->simulated_clock && preg_match('/^(\d{2}):(\d{2})$/', $workspace->simulated_clock, $m)) {
            return $now->setTime((int) $m[1], (int) $m[2], 0);
        }

        return $now;
    }

    protected function isWithinWorkHoursFor(Workspace $workspace, CarbonImmutable $at): bool
    {
        $hm = $at->format('H:i');

        return $hm >= ($workspace->work_start ?: '09:00') && $hm <= ($workspace->work_end ?: '18:00');
    }

    protected function recomputeMemberTelemetry(Member $member, Workspace $workspace): Member
    {
        if (class_exists(TelemetryCalculator::class) && method_exists(TelemetryCalculator::class, 'recomputeMember')) {
            return app(TelemetryCalculator::class)->recomputeMember($member);
        }

        $active = Ticket::where('assigned_member_id', $member->id)
            ->whereIn('status', [TicketStatus::ASSIGNED->value, TicketStatus::IN_PROGRESS->value])
            ->get();

        $deepFocus = $member->deep_focus_until?->isFuture() ?? false;
        $cooldown = $member->cooldown_until?->isFuture() ?? false;
        $tripped = $member->circuit_tripped_until?->isFuture() ?? false;
        $load = min(
            100,
            $active->sum(fn (Ticket $t) => ((int) $t->cognitive_weight) * 12)
            + (($active->contains('status', TicketStatus::IN_PROGRESS) || $deepFocus) ? 15 : 0)
            + (((int) $member->late_night_count_48h * 10) + ($cooldown ? 20 : 0))
        );

        $state = match (true) {
            $tripped || $load >= $workspace->red_threshold || ($cooldown && $load >= 50) => CircuitState::OPEN,
            $load >= $workspace->amber_threshold || $deepFocus || $cooldown => CircuitState::HALF_OPEN,
            default => CircuitState::CLOSED,
        };

        $member->update(['active_load_pct' => $load, 'circuit_state' => $state]);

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
            $members = Member::where('workspace_id', $workspace->id)->orderBy('active_load_pct')->get();
            $text = mb_strtolower($ticket->title.' '.$ticket->description);
            $isCritical = $ticket->ticket_type === TicketType::INCIDENT || preg_match('/down|gagal|pembayaran|kritis|checkout|500/', $text) === 1;
            $dept = match (true) {
                preg_match('/laporan|transaksi|invoice|finance/', $text) === 1 => Department::FINANCE,
                preg_match('/desain|ui|banner|katalog/', $text) === 1 => Department::CREATIVE,
                preg_match('/komplain|pesanan|voucher/', $text) === 1 => Department::CS,
                preg_match('/operasional|vip/', $text) === 1 => Department::OPERATIONS,
                default => Department::IT,
            };

            $preferred = $members->firstWhere('department', $dept) ?? $members->first();
            $weight = $isCritical ? 4 : ($ticket->ticket_type === TicketType::REVISION ? 2 : 3);
            [$action, $target, $protected, $status, $scheduled, $reason] = [
                DecisionAction::ALLOW,
                $preferred,
                null,
                TicketStatus::ASSIGNED,
                null,
                "Kapasitas {$preferred?->name} ({$preferred?->active_load_pct}%) aman untuk menangani tiket ini.",
            ];

            if (! $withinHours && ! $isCritical) {
                $action = DecisionAction::THROTTLE;
                $status = TicketStatus::QUEUED_DIGEST;
                $scheduled = $now->addDay()->setTimeFromTimeString($workspace->work_start ?: '09:00');
                $protected = $preferred;
                $preferred?->increment('protected_count');
                $reason = "Di luar jam kerja ({$now->format('H:i')} WIB): ditahan ke Morning Digest {$workspace->work_start} untuk melindungi {$preferred?->name}.";
            } elseif (! $withinHours) {
                $standby = $members->where('is_standby', true)->where('circuit_state', CircuitState::CLOSED)->first();
                if ($standby) {
                    $action = $standby->id === $preferred?->id ? DecisionAction::ALLOW : DecisionAction::REROUTE;
                    $target = $standby;
                    $protected = $standby->id !== $preferred?->id ? $preferred : null;
                    $protected?->increment('protected_count');
                    $reason = "Insiden kritis malam diarahkan ke {$standby->name} (Standby CLOSED).";
                } else {
                    [$action, $status, $target, $reason] = [DecisionAction::ESCALATE_LEAD, TicketStatus::ESCALATED_LEAD, null, 'Insiden kritis malam tanpa standby sehat; dieskalasi ke Lead.'];
                }
            } elseif ($preferred && ($preferred->circuit_state === CircuitState::OPEN || ($preferred->active_load_pct >= $workspace->amber_threshold && $weight >= 3))) {
                $peer = $members->where('id', '!=', $preferred->id)->where('circuit_state', CircuitState::CLOSED)->first();
                $protected = $preferred;
                $preferred->increment('protected_count');
                if ($peer) {
                    [$action, $target, $reason] = [DecisionAction::REROUTE, $peer, "{$preferred->name} padat ({$preferred->active_load_pct}%); dialihkan ke {$peer->name}."];
                } else {
                    $preferred->update([
                        'circuit_state' => CircuitState::OPEN,
                        'circuit_tripped_until' => now()->addMinutes($workspace->cooldown_minutes),
                        'cooldown_until' => now()->addMinutes($workspace->cooldown_minutes),
                    ]);
                    [$action, $target, $status, $reason] = [DecisionAction::TRIP_CIRCUIT, null, $isCritical ? TicketStatus::ESCALATED_LEAD : TicketStatus::PARKED_CIRCUIT, "Sirkuit {$preferred->name} memutus arus otomatis."];
                }
            }

            $ticket->update(['status' => $status, 'assigned_member_id' => $target?->id, 'cognitive_weight' => $weight, 'scheduled_release_at' => $scheduled]);
            if ($target && $status === TicketStatus::ASSIGNED) {
                $this->recomputeMemberTelemetry($target, $workspace);
            }

            return $this->recordDecisionAndEvent($workspace, $ticket, $action, $target, $protected, $reason, $isCritical ? 0.89 : 0.21, $withinHours ? 0.14 : 0.86, $weight);
        });
    }

    protected function applyOverrideViaEngine(Ticket $ticket, Member $targetMember, ?User $lead, string $reason): DecisionLog
    {
        if (class_exists(CircuitBreakerEngine::class) && method_exists(CircuitBreakerEngine::class, 'applyManualOverride')) {
            return app(CircuitBreakerEngine::class)->applyManualOverride($ticket, $targetMember, $lead, $reason);
        }

        return DB::transaction(function () use ($ticket, $targetMember, $lead, $reason): DecisionLog {
            $prev = $ticket->assignedMember;
            $ticket->update(['status' => TicketStatus::ASSIGNED, 'assigned_member_id' => $targetMember->id, 'scheduled_release_at' => null]);
            $this->recomputeMemberTelemetry($targetMember, $ticket->workspace);
            if ($prev && $prev->id !== $targetMember->id) {
                $this->recomputeMemberTelemetry($prev, $ticket->workspace);
            }

            return $this->recordDecisionAndEvent(
                $ticket->workspace,
                $ticket,
                DecisionAction::ALLOW,
                $targetMember,
                $prev,
                "Manual Override ke {$targetMember->name}: {$reason}",
                0.9,
                0.1,
                (int) $ticket->cognitive_weight,
                $lead,
                $reason
            );
        });
    }

    protected function releaseDigestIfDue(Workspace $workspace): int
    {
        if (class_exists(DigestReleaseService::class) && method_exists(DigestReleaseService::class, 'releaseDueIfWorkHours')) {
            return app(DigestReleaseService::class)->releaseDueIfWorkHours($workspace);
        }

        if (! $this->isWithinWorkHoursFor($workspace, $this->effectiveNowFor($workspace))) {
            return 0;
        }

        $due = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::QUEUED_DIGEST->value, TicketStatus::PARKED_CIRCUIT->value])
            ->where('scheduled_release_at', '<=', now())
            ->get();
        $due->each(fn (Ticket $t) => $this->routeTicketViaEngine($t));

        return $due->count();
    }

    protected function releaseAllDigestNow(Workspace $workspace, ?User $actor = null): int
    {
        if (class_exists(DigestReleaseService::class) && method_exists(DigestReleaseService::class, 'releaseAllNow')) {
            return app(DigestReleaseService::class)->releaseAllNow($workspace, $actor);
        }

        if (! $this->isWithinWorkHoursFor($workspace, $this->effectiveNowFor($workspace))) {
            $workspace->update(['simulated_clock' => $workspace->work_start ?: '09:00']);
        }

        $tickets = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::QUEUED_DIGEST->value, TicketStatus::PARKED_CIRCUIT->value])
            ->get();
        $tickets->each(fn (Ticket $t) => $this->routeTicketViaEngine($t));

        return $tickets->count();
    }

    protected function runChaosPresetViaEngine(Workspace $workspace, string $presetKey): void
    {
        if (class_exists(ChaosSimulatorService::class) && method_exists(ChaosSimulatorService::class, 'runPreset')) {
            app(ChaosSimulatorService::class)->runPreset($workspace, $presetKey);

            return;
        }

        $presets = [
            'night_storm' => ['clock' => '22:30', 'items' => [
                [TicketSource::SIMULATOR, TicketType::INCIDENT, 'Gateway payment 504 timeout di production', 'Pembayaran QRIS dan VA gagal total di jam malam.', 4],
                [TicketSource::SIMULATOR, TicketType::REVISION, 'Urgent tolong ganti warna banner promo malam ini', 'Revisi visual non-kritis pukul 22:30 WIB.', 1],
            ]],
            'daytime_deep_focus' => ['clock' => '10:30', 'items' => [
                [TicketSource::SIMULATOR, TicketType::BUG, 'Bug filter harga di halaman promo web', 'Urutan filter diskon tidak konsisten.', 3],
            ]],
            'overloaded_revision' => ['clock' => '15:00', 'items' => [
                [TicketSource::SIMULATOR, TicketType::REVISION, 'Revisi struktur skema laporan keuangan Q4', 'Perubahan besar rekonsiliasi kuartal.', 4],
            ]],
            'cross_division_vip' => ['clock' => '14:00', 'items' => [
                [TicketSource::CS_DESK, TicketType::COMPLAINT, 'Komplain mitra VIP: selisih rekonsiliasi invoice korporat', 'Mitra korporat butuh penyesuaian invoice Finance/Ops.', 3],
            ]],
        ];

        $cfg = $presets[$presetKey] ?? null;
        if (! $cfg) {
            return;
        }

        $workspace->update(['simulated_clock' => $cfg['clock']]);
        if ($presetKey === 'daytime_deep_focus') {
            Member::where('workspace_id', $workspace->id)->where('department', Department::IT)->first()?->update(['deep_focus_until' => now()->addMinutes(45)]);
        } elseif ($presetKey === 'overloaded_revision') {
            Member::where('workspace_id', $workspace->id)->orderByDesc('active_load_pct')->first()?->update(['active_load_pct' => 92, 'circuit_state' => CircuitState::OPEN]);
        }

        foreach ($cfg['items'] as [$source, $type, $title, $desc, $weight]) {
            $ticket = Ticket::create([
                'workspace_id' => $workspace->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => $source,
                'ticket_type' => $type,
                'title' => $title,
                'description' => $desc,
                'reporter_name' => 'Chaos Simulator',
                'status' => TicketStatus::INTAKE,
                'cognitive_weight' => $weight,
            ]);
            $this->routeTicketViaEngine($ticket);
        }
    }

    protected function startMemberFocus(Ticket $ticket, Member $member, Workspace $workspace): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'startFocus')) {
            app(MemberExecutionService::class)->startFocus($ticket, $member);

            return;
        }

        $ticket->update(['status' => TicketStatus::IN_PROGRESS, 'started_at' => $ticket->started_at ?? now()]);
        $member->update(['deep_focus_until' => now()->addMinutes(45)]);
        TicketEvent::create(['ticket_id' => $ticket->id, 'actor_type' => 'member', 'actor_name' => $member->name, 'event_type' => 'focus_started', 'created_at' => now()]);
        $this->recomputeMemberTelemetry($member, $workspace);
    }

    protected function requestMemberHelp(Ticket $ticket, Member $member, Workspace $workspace): void
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'requestHelp')) {
            app(MemberExecutionService::class)->requestHelp($ticket, $member);

            return;
        }

        $peer = Member::where('workspace_id', $workspace->id)->where('id', '!=', $member->id)->where('circuit_state', CircuitState::CLOSED)->orderBy('active_load_pct')->first();
        if ($peer) {
            $ticket->update(['status' => TicketStatus::ASSIGNED, 'assigned_member_id' => $peer->id]);
            $member->increment('protected_count');
            $this->recordDecisionAndEvent($workspace, $ticket, DecisionAction::REROUTE, $peer, $member, "{$member->name} meminta bantuan rekan; dialihkan ke {$peer->name}.", 0.45, 0.25, (int) $ticket->cognitive_weight);
            $this->recomputeMemberTelemetry($peer, $workspace);
        } else {
            $ticket->update(['status' => TicketStatus::ESCALATED_LEAD, 'assigned_member_id' => null]);
            $this->recordDecisionAndEvent($workspace, $ticket, DecisionAction::ESCALATE_LEAD, null, $member, 'Semua rekan padat; dieskalasi ke Team Lead.', 0.7, 0.4, (int) $ticket->cognitive_weight);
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

        $updates = [];
        if (! Ticket::where('assigned_member_id', $member->id)->where('status', TicketStatus::IN_PROGRESS->value)->exists()) {
            $updates['deep_focus_until'] = null;
        }
        if ($ticket->cognitive_weight >= 4 || ! $this->isWithinWorkHoursFor($workspace, $this->effectiveNowFor($workspace))) {
            $updates['cooldown_until'] = now()->addMinutes($workspace->cooldown_minutes);
        }
        if ($updates !== []) {
            $member->update($updates);
        }

        TicketEvent::create(['ticket_id' => $ticket->id, 'actor_type' => 'member', 'actor_name' => $member->name, 'event_type' => 'resolved', 'created_at' => now()]);
        $this->recomputeMemberTelemetry($member, $workspace);
    }

    protected function releaseMemberBreakQueue(Member $member, Workspace $workspace): int
    {
        if (class_exists(MemberExecutionService::class) && method_exists(MemberExecutionService::class, 'endFocusAndReleaseBreakQueue')) {
            return app(MemberExecutionService::class)->endFocusAndReleaseBreakQueue($member);
        }

        $member->update(['deep_focus_until' => null]);
        $count = Ticket::where('assigned_member_id', $member->id)->where('status', TicketStatus::QUEUED_BREAK->value)->update(['status' => TicketStatus::ASSIGNED->value]);
        $this->recomputeMemberTelemetry($member, $workspace);

        return $count;
    }

    private function recordDecisionAndEvent(
        Workspace $workspace,
        Ticket $ticket,
        DecisionAction $action,
        ?Member $target,
        ?Member $protected,
        string $reason,
        float $blockerProb,
        float $recoveryProb,
        int $weight,
        ?User $lead = null,
        ?string $overrideReason = null,
    ): DecisionLog {
        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => $lead ? 'lead' : 'system',
            'actor_name' => $lead?->name ?? 'Jev Gatekeeper (Fallback)',
            'event_type' => $lead ? 'manual_override' : 'routed_'.$action->value,
            'created_at' => now(),
        ]);

        return DecisionLog::create([
            'workspace_id' => $workspace->id,
            'ticket_id' => $ticket->id,
            'decision_source' => DecisionSource::FALLBACK,
            'action' => $action,
            'target_member_id' => $target?->id,
            'protected_member_id' => $protected?->id,
            'critical_blocker_prob' => $blockerProb,
            'recovery_violation_prob' => $recoveryProb,
            'cognitive_impact_score' => $weight * 20,
            'sticky_revision_prob' => $ticket->parent_ticket_id ? 0.82 : 0.15,
            'confidence' => $lead ? 1.0 : 0.895,
            'raw_response' => ['source' => 'temporary_fallback', 'action' => $action->value],
            'state_snapshot' => ['simulated_clock' => $workspace->simulated_clock, 'target' => $target?->name, 'protected' => $protected?->name],
            'reason_summary' => $reason,
            'overridden_by_user_id' => $lead?->id,
            'override_reason' => $overrideReason,
            'overridden_at' => $lead ? now() : null,
        ]);
    }
}
