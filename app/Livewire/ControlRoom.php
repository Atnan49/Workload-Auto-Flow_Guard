<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\ControlRoom
 * Route: /control-room (halaman bintang utama, wire:poll.2s).
 */

namespace App\Livewire;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Livewire\Concerns\HandlesWafGuardEngine;
use App\Livewire\Concerns\ResolvesWorkspace;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Control Room Operasional - WafGuard')]
class ControlRoom extends Component
{
    use HandlesWafGuardEngine;
    use ResolvesWorkspace;

    public string $divisionFilter = 'all';

    public bool $showDigestDrawer = false;

    public bool $showOverrideModal = false;

    public ?int $overrideTicketId = null;

    public ?int $overrideMemberId = null;

    public string $overrideReason = '';

    public ?string $flashMessage = null;

    public function mount(): void
    {
        $this->requireAuthorizedWorkspace(UserRole::LEAD, UserRole::CS);
    }

    public function releaseDigestNow(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $count = $this->releaseAllDigestNow($workspace, Auth::user());
        $this->showDigestDrawer = false;
        $this->flashMessage = $count > 0
            ? "{$count} tiket Morning Digest / Parkir Sirkuit telah dievaluasi ulang."
            : 'Tidak ada tiket tertahan di antrean Digest saat ini.';
    }

    public function openOverrideModal(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $ticket = Ticket::with(['assignedMember', 'decisionLogs' => fn ($q) => $q->latest()])->where('workspace_id', $workspace->id)->findOrFail($ticketId);
        $latestDomain = $ticket->decisionLogs->first()?->raw_response['domain'] ?? null;
        $targetDepartment = $ticket->assignedMember?->department
            ?? (is_string($latestDomain) && trim($latestDomain) !== '' ? trim($latestDomain) : null)
            ?? match ($ticket->ticket_type) {
                \App\Enums\TicketType::COMPLAINT => Department::CS->value,
                \App\Enums\TicketType::BUG, \App\Enums\TicketType::INCIDENT => Department::IT->value,
                default => null,
            };

        $candidates = Member::where('workspace_id', $workspace->id)
            ->where('availability_status', \App\Enums\MemberAvailability::AVAILABLE->value)
            ->orderBy('active_load_pct')
            ->get();

        $matchingDept = $targetDepartment !== null
            ? $candidates->filter(fn (Member $m): bool => strcasecmp($m->department, $targetDepartment) === 0)
            : collect();

        $defaultMember = ($matchingDept->isNotEmpty()
            ? $matchingDept->where('circuit_state', CircuitState::CLOSED)->first()
                ?? $matchingDept->first()
            : null)
            ?? $candidates->where('circuit_state', CircuitState::CLOSED)->first()
            ?? $candidates->first()
            ?? Member::where('workspace_id', $workspace->id)->orderBy('active_load_pct')->first();

        $this->overrideTicketId = $ticket->id;
        $this->overrideMemberId = $ticket->assigned_member_id ?? $defaultMember?->id;
        $this->overrideReason = '';
        $this->showOverrideModal = true;
    }

    public function submitOverride(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $this->validate([
            'overrideTicketId' => ['required', 'integer'],
            'overrideMemberId' => ['required', 'integer', 'exists:members,id'],
            'overrideReason' => ['required', 'string', 'min:5', 'max:300'],
        ], [
            'overrideReason.required' => 'Alasan Manual Override wajib diisi untuk jejak audit.',
        ]);

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($this->overrideTicketId);
        $member = Member::where('workspace_id', $workspace->id)->findOrFail($this->overrideMemberId);

        $this->applyOverrideViaEngine($ticket, $member, Auth::user(), $this->overrideReason);

        $this->showOverrideModal = false;
        $this->flashMessage = "Manual Override: {$ticket->tracking_code} dialihkan ke {$member->name}.";
    }

    public function selfAssignEscalated(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($ticketId);
        $leadMember = Auth::user()?->member
            ?? Member::where('workspace_id', $workspace->id)->where('department', Department::OPERATIONS->value)->first()
            ?? Member::where('workspace_id', $workspace->id)->first();

        if ($leadMember) {
            $this->applyOverrideViaEngine($ticket, $leadMember, Auth::user(), 'Self-Assign oleh Team Lead dari antrean eskalasi.');
            $this->flashMessage = "{$ticket->tracking_code} diambil alih langsung oleh {$leadMember->name}.";
        }
    }

    public function deferToDigest(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $ticket = Ticket::with('assignedMember')->where('workspace_id', $workspace->id)->findOrFail($ticketId);
        $previousMember = $ticket->assignedMember;
        $now = $this->effectiveNowFor($workspace);
        $ticket->update([
            'status' => TicketStatus::QUEUED_DIGEST,
            'assigned_member_id' => null,
            'scheduled_release_at' => $now->addDay()->setTimeFromTimeString($workspace->work_start ?: '09:00'),
        ]);

        if ($previousMember !== null) {
            $this->recomputeMemberTelemetry($previousMember, $workspace);
        }

        $this->flashMessage = "{$ticket->tracking_code} ditunda ke Morning Digest {$workspace->work_start}.";
    }

    public function render(): View
    {
        $workspace = $this->resolveActiveWorkspace();
        $this->releaseDigestIfDue($workspace);

        $allMembers = Member::with(['assignedTickets' => fn ($q) => $q->whereIn('status', [TicketStatus::ASSIGNED->value, TicketStatus::IN_PROGRESS->value])])
            ->where('workspace_id', $workspace->id)
            ->orderBy('id')
            ->get();

        $workspaceDepartments = $allMembers
            ->groupBy('department')
            ->map(fn ($group, string $name): array => [
                'name' => $name,
                'count' => $group->count(),
            ])
            ->values();

        if ($this->divisionFilter !== 'all' && ! $workspaceDepartments->contains(fn (array $d): bool => strcasecmp($d['name'], $this->divisionFilter) === 0)) {
            $this->divisionFilter = 'all';
        }

        $filteredMembers = $this->divisionFilter === 'all'
            ? $allMembers
            : $allMembers->filter(fn (Member $m): bool => strcasecmp($m->department, $this->divisionFilter) === 0);

        $recentLogs = DecisionLog::with(['ticket', 'targetMember', 'protectedMember'])
            ->where('workspace_id', $workspace->id)
            ->latest()
            ->take(8)
            ->get();

        $digestTickets = Ticket::with('assignedMember')
            ->where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::QUEUED_DIGEST->value, TicketStatus::PARKED_CIRCUIT->value])
            ->latest()
            ->get();

        $escalatedTickets = Ticket::with('assignedMember')
            ->where('workspace_id', $workspace->id)
            ->where('status', TicketStatus::ESCALATED_LEAD->value)
            ->latest()
            ->get();

        $healthyCount = $allMembers->where('circuit_state', CircuitState::CLOSED)->count();
        $totalMembers = $allMembers->count();
        $totalTickets = Ticket::where('workspace_id', $workspace->id)->count();
        $activeTicketsCount = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::ASSIGNED->value, TicketStatus::IN_PROGRESS->value])
            ->count();
        $resolvedTicketsCount = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::RESOLVED->value, TicketStatus::CS_RESOLVED->value])
            ->count();

        $filteredByJevCount = DecisionLog::where('workspace_id', $workspace->id)
            ->whereIn('action', [DecisionAction::THROTTLE->value, DecisionAction::REROUTE->value, DecisionAction::TRIP_CIRCUIT->value])
            ->count();

        $jevLiveCount = DecisionLog::where('workspace_id', $workspace->id)
            ->where('decision_source', DecisionSource::JEV->value)
            ->count();
        $allLogsCount = DecisionLog::where('workspace_id', $workspace->id)->count();
        $jevCoveragePct = $allLogsCount > 0 ? (int) round(($jevLiveCount / $allLogsCount) * 100) : null;
        $unavailableCount = $allMembers->filter(fn (Member $m) => ! $m->isAvailable())->count();

        $effectiveNow = $this->effectiveNowFor($workspace);
        $isWithinWorkHours = $this->isWithinWorkHoursFor($workspace, $effectiveNow);
        $canLeadAction = $this->canPerformAction($workspace, UserRole::LEAD);
        $overrideTicket = $this->overrideTicketId
            ? Ticket::with('assignedMember')->where('workspace_id', $workspace->id)->find($this->overrideTicketId)
            : null;

        return view('livewire.control-room', [
            'workspace' => $workspace,
            'allMembers' => $allMembers,
            'members' => $filteredMembers,
            'workspaceDepartments' => $workspaceDepartments,
            'recentLogs' => $recentLogs,
            'digestTickets' => $digestTickets,
            'escalatedTickets' => $escalatedTickets,
            'overrideTicket' => $overrideTicket,
            'healthyCount' => $healthyCount,
            'unavailableCount' => $unavailableCount,
            'totalMembers' => $totalMembers,
            'totalTickets' => $totalTickets,
            'activeTicketsCount' => $activeTicketsCount,
            'resolvedTicketsCount' => $resolvedTicketsCount,
            'filteredByJevCount' => $filteredByJevCount,
            'jevLiveCount' => $jevLiveCount,
            'allLogsCount' => $allLogsCount,
            'jevCoveragePct' => $jevCoveragePct,
            'effectiveNow' => $effectiveNow,
            'isWithinWorkHours' => $isWithinWorkHours,
            'canLeadAction' => $canLeadAction,
        ]);
    }
}
