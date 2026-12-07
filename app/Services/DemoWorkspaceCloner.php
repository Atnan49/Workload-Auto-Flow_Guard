<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoWorkspaceCloner
{
    public function resolveOrCloneForSession(Session $session): Workspace
    {
        $this->pruneStaleClones();

        if ($session->has('active_workspace_id')) {
            $existing = Workspace::where('id', $session->get('active_workspace_id'))
                ->where('is_demo', true)
                ->first();

            if ($existing !== null) {
                return $existing;
            }
        }

        $template = Workspace::where('demo_template', true)->firstOrFail();

        $clone = DB::transaction(function () use ($template): Workspace {
            $workspace = Workspace::create([
                'owner_user_id' => $template->owner_user_id,
                'name' => $template->name,
                'slug' => 'demo-'.Str::lower(Str::random(8)),
                'is_demo' => true,
                'demo_template' => false,
                'work_start' => $template->work_start,
                'work_end' => $template->work_end,
                'timezone' => $template->timezone,
                'simulated_clock' => $template->simulated_clock,
                'amber_threshold' => $template->amber_threshold,
                'red_threshold' => $template->red_threshold,
                'cooldown_minutes' => $template->cooldown_minutes,
                'webhook_secret' => Str::random(64),
            ]);

            $this->cloneChildren($template, $workspace);

            return $workspace;
        });

        $session->put('active_workspace_id', $clone->id);

        return $clone;
    }

    public function resetDemoWorkspace(Workspace $workspace): Workspace
    {
        if (! $workspace->is_demo || $workspace->demo_template) {
            return $workspace;
        }

        $template = Workspace::where('demo_template', true)->firstOrFail();

        return DB::transaction(function () use ($template, $workspace): Workspace {
            DecisionLog::where('workspace_id', $workspace->id)->delete();
            Ticket::where('workspace_id', $workspace->id)->delete();
            Member::where('workspace_id', $workspace->id)->delete();

            $workspace->update([
                'work_start' => $template->work_start,
                'work_end' => $template->work_end,
                'timezone' => $template->timezone,
                'simulated_clock' => $template->simulated_clock,
                'amber_threshold' => $template->amber_threshold,
                'red_threshold' => $template->red_threshold,
                'cooldown_minutes' => $template->cooldown_minutes,
            ]);

            $this->cloneChildren($template, $workspace);

            return $workspace->fresh();
        });
    }

    private function cloneChildren(Workspace $template, Workspace $target): void
    {
        $memberMap = [];
        foreach ($template->members()->orderBy('id')->get() as $member) {
            $clonedMember = Member::create([
                'workspace_id' => $target->id,
                'user_id' => $member->user_id,
                'name' => $member->name,
                'role_title' => $member->role_title,
                'department' => $member->department,
                'skills' => $member->skills,
                'is_standby' => $member->is_standby,
                'shift_start' => $member->shift_start,
                'shift_end' => $member->shift_end,
                'active_load_pct' => $member->active_load_pct,
                'circuit_state' => $member->circuit_state,
                'deep_focus_until' => $member->deep_focus_until,
                'cooldown_until' => $member->cooldown_until,
                'circuit_tripped_until' => $member->circuit_tripped_until,
                'late_night_count_48h' => $member->late_night_count_48h,
                'protected_count' => $member->protected_count,
            ]);
            $memberMap[$member->id] = $clonedMember->id;
        }

        $ticketMap = [];
        foreach ($template->tickets()->orderBy('id')->get() as $ticket) {
            $clonedTicket = Ticket::create([
                'workspace_id' => $target->id,
                'tracking_code' => Ticket::generateTrackingCode(),
                'source' => $ticket->source,
                'ticket_type' => $ticket->ticket_type,
                'title' => $ticket->title,
                'description' => $ticket->description,
                'reporter_name' => $ticket->reporter_name,
                'reporter_contact' => $ticket->reporter_contact,
                'cs_notes' => $ticket->cs_notes,
                'parent_ticket_id' => $ticket->parent_ticket_id ? ($ticketMap[$ticket->parent_ticket_id] ?? null) : null,
                'status' => $ticket->status,
                'assigned_member_id' => $ticket->assigned_member_id ? ($memberMap[$ticket->assigned_member_id] ?? null) : null,
                'cognitive_weight' => $ticket->cognitive_weight,
                'scheduled_release_at' => $ticket->scheduled_release_at,
                'resolution_note' => $ticket->resolution_note,
                'started_at' => $ticket->started_at,
                'resolved_at' => $ticket->resolved_at,
            ]);
            $ticketMap[$ticket->id] = $clonedTicket->id;
        }

        foreach ($template->decisionLogs()->orderBy('id')->get() as $log) {
            $mappedTicketId = $ticketMap[$log->ticket_id] ?? null;
            if ($mappedTicketId === null) {
                continue;
            }

            DecisionLog::create([
                'workspace_id' => $target->id,
                'ticket_id' => $mappedTicketId,
                'decision_source' => $log->decision_source,
                'action' => $log->action,
                'target_member_id' => $log->target_member_id ? ($memberMap[$log->target_member_id] ?? null) : null,
                'protected_member_id' => $log->protected_member_id ? ($memberMap[$log->protected_member_id] ?? null) : null,
                'critical_blocker_prob' => $log->critical_blocker_prob,
                'recovery_violation_prob' => $log->recovery_violation_prob,
                'cognitive_impact_score' => $log->cognitive_impact_score,
                'sticky_revision_prob' => $log->sticky_revision_prob,
                'confidence' => $log->confidence,
                'raw_response' => $log->raw_response,
                'state_snapshot' => $log->state_snapshot,
                'reason_summary' => $log->reason_summary,
                'overridden_by_user_id' => $log->overridden_by_user_id,
                'override_reason' => $log->override_reason,
                'overridden_at' => $log->overridden_at,
            ]);
        }
    }

    private function pruneStaleClones(): void
    {
        Workspace::where('is_demo', true)
            ->where('demo_template', false)
            ->where('created_at', '<', now()->subHours(24))
            ->delete();
    }
}
