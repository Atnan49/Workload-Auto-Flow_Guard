<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\FocusWorkspace
 * Route: /workspace (wire:poll.2s).
 * Sesuai 05 - Employee Focus Workspace di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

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
#[Title('Workspace Fokus Pribadi — WafGuard')]
class FocusWorkspace extends Component
{
    use HandlesWafGuardEngine;
    use ResolvesWorkspace;

    public ?int $selectedMemberId = null;

    public string $resolutionNote = '';

    public bool $guardActive = true;

    public ?string $flashMessage = null;

    public function mount(): void
    {
        $workspace = $this->requireAuthorizedWorkspace();
        if (! $workspace) {
            return;
        }

        $user = Auth::user();
        if (! $workspace->is_demo && $user?->member) {
            $this->selectedMemberId = $user->member->id;
        } else {
            $this->selectedMemberId = Member::where('workspace_id', $workspace->id)->orderBy('id')->value('id');
        }
    }

    public function selectMember(int|string $memberId): void
    {
        $workspace = $this->requireAuthorizedWorkspace();
        if (! $workspace || ! $this->canPerformAction($workspace, UserRole::LEAD)) {
            return;
        }

        $member = Member::where('workspace_id', $workspace->id)->findOrFail((int) $memberId);
        $this->selectedMemberId = $member->id;
    }

    public function startFocus(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace();
        if (! $workspace) {
            return;
        }

        $member = $this->resolveActiveMember($workspace->id);
        if (! $member) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)
            ->where('assigned_member_id', $member->id)
            ->findOrFail($ticketId);

        $this->startMemberFocus($ticket, $member, $workspace);
        $this->flashMessage = "Mode Deep Focus 45 menit dimulai untuk {$ticket->tracking_code}.";
    }

    public function requestHelp(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace();
        if (! $workspace) {
            return;
        }

        $member = $this->resolveActiveMember($workspace->id);
        if (! $member) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)
            ->where('assigned_member_id', $member->id)
            ->findOrFail($ticketId);

        $this->requestMemberHelp($ticket, $member, $workspace);
        $this->flashMessage = "Permintaan bantuan rekan untuk {$ticket->tracking_code} telah diproses Jev.";
    }

    public function completeTicket(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace();
        if (! $workspace) {
            return;
        }

        $member = $this->resolveActiveMember($workspace->id);
        if (! $member) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)
            ->where('assigned_member_id', $member->id)
            ->findOrFail($ticketId);

        $this->completeMemberTicket($ticket, $member, $workspace, $this->resolutionNote);
        $this->resolutionNote = '';
        $this->flashMessage = "Tiket {$ticket->tracking_code} selesai dan beban Anda diturunkan.";
    }

    public function endFocusAndReleaseBreakQueue(): void
    {
        $workspace = $this->requireAuthorizedWorkspace();
        if (! $workspace) {
            return;
        }

        $member = $this->resolveActiveMember($workspace->id);
        if (! $member) {
            return;
        }

        $released = $this->releaseMemberBreakQueue($member, $workspace);
        $this->flashMessage = "Deep Focus diakhiri; {$released} tugas dari Next-Break Queue siap dikerjakan.";
    }

    protected function resolveActiveMember(int $workspaceId): ?Member
    {
        $user = Auth::user();
        if ($user && $user->role !== UserRole::LEAD) {
            return Member::where('workspace_id', $workspaceId)->where('user_id', $user->id)->first();
        }

        return Member::where('workspace_id', $workspaceId)->find($this->selectedMemberId)
            ?? Member::where('workspace_id', $workspaceId)->orderBy('id')->first();
    }

    public function render(): View
    {
        $workspace = $this->resolveActiveWorkspace();
        $this->releaseDigestIfDue($workspace);

        $allMembers = Member::where('workspace_id', $workspace->id)->orderBy('id')->get();
        $activeMember = $this->resolveActiveMember($workspace->id);
        $canSwitchMember = $this->canPerformAction($workspace, UserRole::LEAD);

        $activeQueue = $activeMember
            ? Ticket::where('workspace_id', $workspace->id)
                ->where('assigned_member_id', $activeMember->id)
                ->whereIn('status', [TicketStatus::IN_PROGRESS->value, TicketStatus::ASSIGNED->value])
                ->orderByRaw("CASE WHEN status = 'in_progress' THEN 0 ELSE 1 END")
                ->latest()
                ->get()
            : collect();

        $breakQueue = $activeMember
            ? Ticket::where('workspace_id', $workspace->id)
                ->where('assigned_member_id', $activeMember->id)
                ->where('status', TicketStatus::QUEUED_BREAK->value)
                ->latest()
                ->get()
            : collect();

        $protectionLogs = $activeMember
            ? DecisionLog::with('ticket')
                ->where('workspace_id', $workspace->id)
                ->where('protected_member_id', $activeMember->id)
                ->latest()
                ->take(5)
                ->get()
            : collect();

        return view('livewire.focus-workspace', [
            'workspace' => $workspace,
            'allMembers' => $allMembers,
            'activeMember' => $activeMember,
            'canSwitchMember' => $canSwitchMember,
            'activeQueue' => $activeQueue,
            'breakQueue' => $breakQueue,
            'protectionLogs' => $protectionLogs,
        ]);
    }
}
