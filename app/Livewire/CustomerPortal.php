<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\CustomerPortal
 * Route: /lapor/{slug?}
 * Sesuai 03 - Portal Pelaporan (/lapor) di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Livewire\Concerns\HandlesWafGuardEngine;
use App\Livewire\Concerns\ResolvesWorkspace;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\Workspace;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Portal Pelaporan Cerdas — WafGuard')]
class CustomerPortal extends Component
{
    use HandlesWafGuardEngine;
    use ResolvesWorkspace;

    public ?string $slug = null;

    public string $ticketType = 'incident';

    public string $title = '';

    public string $description = '';

    public string $reporterName = '';

    public string $reporterContact = '';

    public string $parentTrackingCode = '';

    public bool $considerCapacity = true;

    #[Url(as: 'kode')]
    public string $trackingCode = '';

    public string $lookupInput = '';

    public ?string $submitFeedback = null;

    public function mount(?string $slug = null): void
    {
        $this->slug = $slug;
        $workspace = $this->resolvePortalWorkspace();

        if ($this->trackingCode === '') {
            $latest = Ticket::where('workspace_id', $workspace->id)->latest()->first();
            if ($latest) {
                $this->trackingCode = $latest->tracking_code;
                $this->lookupInput = $latest->tracking_code;
            }
        } else {
            $this->lookupInput = $this->trackingCode;
        }
    }

    protected function resolvePortalWorkspace(): Workspace
    {
        if ($this->slug) {
            $bySlug = Workspace::where('slug', $this->slug)->first();
            if ($bySlug) {
                return $bySlug;
            }
        }

        return $this->resolveActiveWorkspace();
    }

    public function submitReport(): void
    {
        $workspace = $this->resolvePortalWorkspace();

        $validated = $this->validate([
            'ticketType' => ['required', Rule::in(array_column(TicketType::cases(), 'value'))],
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'reporterName' => ['required', 'string', 'max:100'],
            'reporterContact' => ['nullable', 'string', 'max:100'],
            'parentTrackingCode' => ['nullable', 'string', 'max:24'],
        ], [
            'title.required' => 'Ringkasan masalah wajib diisi.',
            'description.required' => 'Detail kronologi wajib diisi.',
            'reporterName.required' => 'Nama pelapor wajib diisi.',
        ]);

        $parentTicket = null;
        if (trim($validated['parentTrackingCode'] ?? '') !== '') {
            $parentTicket = Ticket::where('workspace_id', $workspace->id)
                ->where('tracking_code', strtoupper(trim($validated['parentTrackingCode'])))
                ->first();
        }

        $ticket = Ticket::create([
            'workspace_id' => $workspace->id,
            'tracking_code' => Ticket::generateTrackingCode(),
            'source' => TicketSource::CUSTOMER_PORTAL,
            'ticket_type' => TicketType::from($validated['ticketType']),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'reporter_name' => $validated['reporterName'],
            'reporter_contact' => $validated['reporterContact'] ?: null,
            'parent_ticket_id' => $parentTicket?->id,
            'status' => TicketStatus::INTAKE,
            'cognitive_weight' => 2,
        ]);

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => 'reporter',
            'actor_name' => $validated['reporterName'],
            'event_type' => 'submitted',
            'metadata' => ['source' => TicketSource::CUSTOMER_PORTAL->value],
            'created_at' => now(),
        ]);

        $this->routeTicketViaEngine($ticket);

        $this->trackingCode = $ticket->tracking_code;
        $this->lookupInput = $ticket->tracking_code;
        $this->submitFeedback = "Laporan berhasil dikirim dan dievaluasi Jev AI dengan kode lacak {$ticket->tracking_code}.";

        $this->reset(['title', 'description', 'parentTrackingCode']);
    }

    public function trackTicket(): void
    {
        $code = strtoupper(trim($this->lookupInput));
        if ($code !== '') {
            $this->trackingCode = $code;
        }
    }

    public function render(): View
    {
        $workspace = $this->resolvePortalWorkspace();

        $trackedTicket = null;
        $latestDecision = null;
        $ticketEvents = collect();

        if (trim($this->trackingCode) !== '') {
            $trackedTicket = Ticket::with(['events' => fn ($q) => $q->latest('created_at')])
                ->where('workspace_id', $workspace->id)
                ->where('tracking_code', strtoupper(trim($this->trackingCode)))
                ->first();

            if ($trackedTicket) {
                $latestDecision = $trackedTicket->decisionLogs()->latest()->first();
                $ticketEvents = $trackedTicket->events;
            }
        }

        return view('livewire.customer-portal', [
            'workspace' => $workspace,
            'trackedTicket' => $trackedTicket,
            'latestDecision' => $latestDecision,
            'ticketEvents' => $ticketEvents,
        ]);
    }
}
