<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\MemberAvailability;
use App\Enums\TicketStatus;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketEvent;
use Illuminate\Support\Facades\DB;

class MemberExecutionService
{
    public function __construct(
        private readonly TelemetryCalculator $telemetry,
    ) {}

    public function startFocus(Ticket $ticket, Member $member): Ticket
    {
        return DB::transaction(function () use ($ticket, $member): Ticket {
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

            $this->telemetry->recomputeMember($member);

            return $ticket->fresh();
        });
    }

    public function requestHelp(Ticket $ticket, Member $member): DecisionLog
    {
        $workspace = $member->workspace;

        return DB::transaction(function () use ($ticket, $member, $workspace): DecisionLog {
            $ticketLoadPoints = ((int) $ticket->cognitive_weight) * 12;
            $peer = Member::where('workspace_id', $workspace->id)
                ->where('id', '!=', $member->id)
                ->where('department', $member->department->value)
                ->where('availability_status', MemberAvailability::AVAILABLE->value)
                ->where('circuit_state', CircuitState::CLOSED->value)
                ->orderBy('active_load_pct')
                ->get()
                ->first(fn (Member $candidate): bool => ($candidate->active_load_pct + $ticketLoadPoints) < $workspace->red_threshold);

            if ($peer !== null) {
                $ticket->update([
                    'status' => TicketStatus::ASSIGNED,
                    'assigned_member_id' => $peer->id,
                ]);
                $member->increment('protected_count');
                $action = DecisionAction::REROUTE;
                $reason = "{$member->name} meminta bantuan rekan; dialihkan ke {$peer->name}.";
            } else {
                $ticket->update([
                    'status' => TicketStatus::ESCALATED_LEAD,
                    'assigned_member_id' => null,
                ]);
                $action = DecisionAction::ESCALATE_LEAD;
                $reason = "Semua rekan divisi {$member->department->value} sedang padat; tiket dieskalasi ke Team Lead.";
            }

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_type' => 'member',
                'actor_name' => $member->name,
                'event_type' => $peer !== null ? 'help_rerouted' : 'help_escalated_lead',
                'created_at' => now(),
            ]);

            $log = DecisionLog::create([
                'workspace_id' => $workspace->id,
                'ticket_id' => $ticket->id,
                'decision_source' => DecisionSource::FALLBACK,
                'action' => $action,
                'target_member_id' => $peer?->id,
                'protected_member_id' => $member->id,
                'critical_blocker_prob' => $peer !== null ? 0.450 : 0.700,
                'recovery_violation_prob' => 0.250,
                'cognitive_impact_score' => ((int) $ticket->cognitive_weight) * 20,
                'sticky_revision_prob' => $ticket->parent_ticket_id !== null ? 0.800 : 0.150,
                'confidence' => 0.900,
                'raw_response' => ['source' => 'member_request_help', 'action' => $action->value],
                'state_snapshot' => ['requester' => $member->name, 'peer' => $peer?->name],
                'reason_summary' => $reason,
            ]);

            if ($peer !== null) {
                $this->telemetry->recomputeMember($peer);
            }
            $this->telemetry->recomputeMember($member);

            return $log;
        });
    }

    public function completeTicket(Ticket $ticket, Member $member, string $note): Ticket
    {
        $workspace = $member->workspace;

        return DB::transaction(function () use ($ticket, $member, $note, $workspace): Ticket {
            $ticket->update([
                'status' => TicketStatus::RESOLVED,
                'resolution_note' => $note !== '' ? $note : 'Diselesaikan melalui Focus Workspace.',
                'resolved_at' => now(),
            ]);

            $updates = [];
            $stillInProgress = Ticket::where('assigned_member_id', $member->id)
                ->where('status', TicketStatus::IN_PROGRESS->value)
                ->exists();

            if (! $stillInProgress) {
                $updates['deep_focus_until'] = null;
            }

            $effectiveNow = $this->telemetry->effectiveNow($workspace);
            $workedAfterHours = ! $this->telemetry->isWithinWorkHours($workspace, $member, $effectiveNow);
            if ($ticket->cognitive_weight >= 4 || $workedAfterHours) {
                $updates['cooldown_until'] = now()->addMinutes($workspace->cooldown_minutes);
            }
            if ($workedAfterHours) {
                $updates['late_night_count_48h'] = min(5, ((int) $member->late_night_count_48h) + 1);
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

            $this->telemetry->recomputeMember($member->fresh());

            return $ticket->fresh();
        });
    }

    public function endFocusAndReleaseBreakQueue(Member $member): int
    {
        return DB::transaction(function () use ($member): int {
            $member->update(['deep_focus_until' => null]);

            $released = Ticket::where('assigned_member_id', $member->id)
                ->where('status', TicketStatus::QUEUED_BREAK->value)
                ->update(['status' => TicketStatus::ASSIGNED->value]);

            $this->telemetry->recomputeMember($member);

            return $released;
        });
    }
}
