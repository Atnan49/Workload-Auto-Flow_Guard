<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\ControlRoom
 * Route: /control-room (halaman bintang utama, wire:poll.2s).
 * Sesuai 01 / 01b / 01c Control Room di UIUXWAFGUARD.figcraft.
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
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Control Room Operasional — WafGuard')]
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

    public function setSimulatedClock(?string $clock): void
    {
        $workspace = $this->resolveActiveWorkspace();
        if (class_exists(WorkspaceContext::class) && method_exists(WorkspaceContext::class, 'setSimulatedClock')) {
            app(WorkspaceContext::class)->setSimulatedClock($workspace, $clock);
        } else {
            $workspace->update(['simulated_clock' => $clock ?: null]);
        }

        $label = $clock ? "Jam simulasi disetel ke {$clock} WIB." : 'Jam simulasi dikembalikan ke Realtime.';
        $this->flashMessage = $label;
    }

    public function triggerChaos(string $presetKey): void
    {
        $workspace = $this->resolveActiveWorkspace();
        $this->runChaosPresetViaEngine($workspace, $presetKey);

        $labels = [
            'night_storm' => 'Skenario Night Storm (22:30 WIB) dijalankan.',
            'daytime_deep_focus' => 'Skenario Daytime Deep Focus (10:30 WIB) dijalankan.',
            'overloaded_revision' => 'Skenario Overload Revisi (15:00 WIB) dijalankan.',
            'cross_division_vip' => 'Skenario Komplain VIP Lintas Divisi dijalankan.',
        ];

        $this->flashMessage = $labels[$presetKey] ?? 'Simulasi beban dijalankan.';
    }

    public function releaseDigestNow(): void
    {
        $workspace = $this->resolveActiveWorkspace();
        if (! $this->canPerformAction($workspace, UserRole::LEAD)) {
            $this->flashMessage = 'Hanya Team Lead (atau mode Demo) yang dapat merilis Digest.';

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
        $workspace = $this->resolveActiveWorkspace();
        if (! $this->canPerformAction($workspace, UserRole::LEAD)) {
            $this->flashMessage = 'Manual Override hanya tersedia untuk Team Lead (atau mode Demo).';

            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->find($ticketId);
        if (! $ticket) {
            return;
        }

        $firstMember = Member::where('workspace_id', $workspace->id)->orderBy('active_load_pct')->first();
        $this->overrideTicketId = $ticket->id;
        $this->overrideMemberId = $ticket->assigned_member_id ?? $firstMember?->id;
        $this->overrideReason = '';
        $this->showOverrideModal = true;
    }

    public function submitOverride(): void
    {
        $workspace = $this->resolveActiveWorkspace();
        if (! $this->canPerformAction($workspace, UserRole::LEAD)) {
            abort(403);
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
        $workspace = $this->resolveActiveWorkspace();
        if (! $this->canPerformAction($workspace, UserRole::LEAD)) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($ticketId);
        $leadMember = Auth::user()?->member
            ?? Member::where('workspace_id', $workspace->id)->where('department', Department::OPERATIONS)->first()
            ?? Member::where('workspace_id', $workspace->id)->first();

        if ($leadMember) {
            $this->applyOverrideViaEngine($ticket, $leadMember, Auth::user(), 'Self-Assign oleh Team Lead dari antrean eskalasi.');
            $this->flashMessage = "{$ticket->tracking_code} diambil alih langsung oleh {$leadMember->name}.";
        }
    }

    public function deferToDigest(int $ticketId): void
    {
        $workspace = $this->resolveActiveWorkspace();
        if (! $this->canPerformAction($workspace, UserRole::LEAD)) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($ticketId);
        $now = $this->effectiveNowFor($workspace);
        $ticket->update([
            'status' => TicketStatus::QUEUED_DIGEST,
            'assigned_member_id' => null,
            'scheduled_release_at' => $now->addDay()->setTimeFromTimeString($workspace->work_start ?: '09:00'),
        ]);

        $this->flashMessage = "{$ticket->tracking_code} ditunda ke Morning Digest {$workspace->work_start}.";
    }

    public function resetDemoState(): void
    {
        $workspace = $this->resolveActiveWorkspace();
        if (! $workspace->is_demo) {
            return;
        }

        $template = Workspace::where('demo_template', true)->first();
        if ($template && $template->id === $workspace->id) {
            $workspace->update(['simulated_clock' => null]);
        }

        $this->flashMessage = 'State Demo Control Room disegarkan.';
    }

    public function render(): View
    {
        $workspace = $this->resolveActiveWorkspace();
        $this->releaseDigestIfDue($workspace);

        $allMembers = Member::with(['assignedTickets' => fn ($q) => $q->whereIn('status', [TicketStatus::ASSIGNED->value, TicketStatus::IN_PROGRESS->value])])
            ->where('workspace_id', $workspace->id)
            ->orderBy('id')
            ->get();

        $filteredMembers = match ($this->divisionFilter) {
            'tech' => $allMembers->filter(fn (Member $m) => in_array($m->department, [Department::IT, Department::CREATIVE], true)),
            'ops' => $allMembers->filter(fn (Member $m) => in_array($m->department, [Department::CS, Department::OPERATIONS, Department::FINANCE], true)),
            default => $allMembers,
        };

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
        $allLogsCount = max(1, DecisionLog::where('workspace_id', $workspace->id)->count());
        $stabilityPct = number_format(min(99.9, 92.0 + ($jevLiveCount / $allLogsCount) * 7.4), 1);

        $effectiveNow = $this->effectiveNowFor($workspace);
        $isWithinWorkHours = $this->isWithinWorkHoursFor($workspace, $effectiveNow);
        $canLeadAction = $this->canPerformAction($workspace, UserRole::LEAD);

        return view('livewire.control-room', [
            'workspace' => $workspace,
            'allMembers' => $allMembers,
            'members' => $filteredMembers,
            'recentLogs' => $recentLogs,
            'digestTickets' => $digestTickets,
            'escalatedTickets' => $escalatedTickets,
            'healthyCount' => $healthyCount,
            'totalMembers' => $totalMembers,
            'totalTickets' => $totalTickets,
            'activeTicketsCount' => $activeTicketsCount,
            'resolvedTicketsCount' => $resolvedTicketsCount,
            'filteredByJevCount' => $filteredByJevCount,
            'stabilityPct' => $stabilityPct,
            'effectiveNow' => $effectiveNow,
            'isWithinWorkHours' => $isWithinWorkHours,
            'canLeadAction' => $canLeadAction,
        ]);
    }
}
