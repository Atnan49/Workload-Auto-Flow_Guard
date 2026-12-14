<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\CsDesk
 * Route: /cs-desk (RBAC: demo atau role lead/cs).
 * Sesuai 04 - Meja Eskalasi CS (/cs-desk) di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

use App\Enums\CircuitState;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Enums\UserRole;
use App\Livewire\Concerns\HandlesWafGuardEngine;
use App\Livewire\Concerns\ResolvesWorkspace;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Meja Eskalasi & Triage CS — WafGuard')]
class CsDesk extends Component
{
    use HandlesWafGuardEngine;
    use ResolvesWorkspace;

    public string $activeTab = 'monitored';

    public string $searchQuery = '';

    public ?int $selectedTicketId = null;

    public string $csNotes = '';

    public bool $showCreateModal = false;

    public string $newTicketType = 'complaint';

    public string $newTitle = '';

    public string $newDescription = '';

    public string $newReporterName = '';

    public string $newReporterContact = '';

    public ?string $flashMessage = null;

    public function mount(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD, UserRole::CS);
        if (! $workspace) {
            return;
        }

        $first = Ticket::where('workspace_id', $workspace->id)
            ->orderByRaw("CASE WHEN status = 'cs_triage' THEN 0 ELSE 1 END")
            ->latest()
            ->first();

        if ($first) {
            $this->selectedTicketId = $first->id;
            $this->csNotes = (string) ($first->cs_notes ?? '');
        }
    }

    public function selectTicket(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD, UserRole::CS);
        if (! $workspace) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($ticketId);
        $this->selectedTicketId = $ticket->id;
        $this->csNotes = (string) ($ticket->cs_notes ?? '');
    }

    public function createCsTicket(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD, UserRole::CS);
        if (! $workspace) {
            return;
        }

        $validated = $this->validate([
            'newTicketType' => ['required', Rule::in(array_column(TicketType::cases(), 'value'))],
            'newTitle' => ['required', 'string', 'min:4', 'max:180'],
            'newDescription' => ['required', 'string', 'min:8', 'max:3000'],
            'newReporterName' => ['required', 'string', 'max:100'],
            'newReporterContact' => ['nullable', 'string', 'max:100'],
        ]);

        $ticket = Ticket::create([
            'workspace_id' => $workspace->id,
            'tracking_code' => Ticket::generateTrackingCode(),
            'source' => TicketSource::CS_DESK,
            'ticket_type' => TicketType::from($validated['newTicketType']),
            'title' => $validated['newTitle'],
            'description' => $validated['newDescription'],
            'reporter_name' => $validated['newReporterName'],
            'reporter_contact' => $validated['newReporterContact'] ?: null,
            'status' => TicketStatus::CS_TRIAGE,
            'cognitive_weight' => 2,
        ]);

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => 'cs',
            'actor_name' => Auth::user()?->name ?? 'Tim CS',
            'event_type' => 'cs_triage_created',
            'created_at' => now(),
        ]);

        $this->selectedTicketId = $ticket->id;
        $this->activeTab = 'triage';
        $this->showCreateModal = false;
        $this->flashMessage = "Laporan kanal CS {$ticket->tracking_code} dicatat ke antrean Triage Baru.";
        $this->reset(['newTitle', 'newDescription', 'newReporterName', 'newReporterContact']);
    }

    public function saveCsNotes(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD, UserRole::CS);
        if (! $workspace) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($ticketId);
        $ticket->update(['cs_notes' => $this->csNotes]);

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => 'cs',
            'actor_name' => Auth::user()?->name ?? 'Tim CS',
            'event_type' => 'cs_note_updated',
            'metadata' => ['note' => $this->csNotes],
            'created_at' => now(),
        ]);

        $this->flashMessage = "Catatan CS pada {$ticket->tracking_code} berhasil disimpan.";
    }

    public function resolveTierOne(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD, UserRole::CS);
        if (! $workspace) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($ticketId);

        $ticket->update([
            'status' => TicketStatus::CS_RESOLVED,
            'cs_notes' => $this->csNotes !== '' ? $this->csNotes : $ticket->cs_notes,
            'resolution_note' => $this->csNotes !== '' ? $this->csNotes : 'Diselesaikan di Meja CS (Tier-1).',
            'resolved_at' => now(),
        ]);

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => 'cs',
            'actor_name' => Auth::user()?->name ?? 'Tim CS',
            'event_type' => 'resolved_cs_tier_one',
            'metadata' => ['note' => $ticket->resolution_note],
            'created_at' => now(),
        ]);

        if ($ticket->assignedMember) {
            $this->recomputeMemberTelemetry($ticket->assignedMember, $workspace);
        }

        $this->flashMessage = "Tiket {$ticket->tracking_code} berhasil diselesaikan di Meja CS (Tier-1).";
    }

    public function escalateToWafGuard(int $ticketId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD, UserRole::CS);
        if (! $workspace) {
            return;
        }

        $ticket = Ticket::where('workspace_id', $workspace->id)->findOrFail($ticketId);

        if ($this->csNotes !== '') {
            $ticket->update(['cs_notes' => $this->csNotes]);
        }

        $log = $this->routeTicketViaEngine($ticket);
        $this->activeTab = 'monitored';
        $this->flashMessage = "Tiket {$ticket->tracking_code} dievaluasi Jev ({$log->action->value}).";
    }

    public function render(): View
    {
        $workspace = $this->resolveActiveWorkspace();

        $allTickets = Ticket::with(['assignedMember', 'decisionLogs' => fn ($q) => $q->latest()])
            ->where('workspace_id', $workspace->id)
            ->latest()
            ->get();

        $triageCount = $allTickets->where('status', TicketStatus::CS_TRIAGE)->count();
        $digestCount = $allTickets->whereIn('status', [TicketStatus::QUEUED_DIGEST, TicketStatus::PARKED_CIRCUIT])->count();
        $monitoredCount = $allTickets->whereNotIn('status', [TicketStatus::CS_TRIAGE, TicketStatus::QUEUED_DIGEST, TicketStatus::PARKED_CIRCUIT])->count();

        $filtered = $allTickets->filter(function (Ticket $t) {
            $matchesTab = match ($this->activeTab) {
                'triage' => $t->status === TicketStatus::CS_TRIAGE,
                'digest' => in_array($t->status, [TicketStatus::QUEUED_DIGEST, TicketStatus::PARKED_CIRCUIT], true),
                default => ! in_array($t->status, [TicketStatus::CS_TRIAGE, TicketStatus::QUEUED_DIGEST, TicketStatus::PARKED_CIRCUIT], true),
            };

            if (! $matchesTab) {
                return false;
            }

            if (trim($this->searchQuery) === '') {
                return true;
            }

            $q = mb_strtolower(trim($this->searchQuery));

            return str_contains(mb_strtolower($t->tracking_code), $q)
                || str_contains(mb_strtolower($t->title), $q)
                || str_contains(mb_strtolower((string) $t->reporter_name), $q);
        })->values();

        $selectedTicket = $filtered->firstWhere('id', $this->selectedTicketId)
            ?? $filtered->first();

        $selectedDecision = $selectedTicket?->decisionLogs?->first();

        $standbyCandidate = Member::where('workspace_id', $workspace->id)
            ->where('availability_status', \App\Enums\MemberAvailability::AVAILABLE->value)
            ->where('circuit_state', CircuitState::CLOSED)
            ->orderByDesc('is_standby')
            ->orderBy('active_load_pct')
            ->first();

        $busyCandidate = Member::where('workspace_id', $workspace->id)
            ->orderByDesc('active_load_pct')
            ->first();

        return view('livewire.cs-desk', [
            'workspace' => $workspace,
            'tickets' => $filtered,
            'selectedTicket' => $selectedTicket,
            'selectedDecision' => $selectedDecision,
            'standbyCandidate' => $standbyCandidate,
            'busyCandidate' => $busyCandidate,
            'triageCount' => $triageCount,
            'digestCount' => $digestCount,
            'monitoredCount' => $monitoredCount,
        ]);
    }
}
