<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Workspace;

class DigestReleaseService
{
    public function __construct(
        private readonly TelemetryCalculator $telemetry,
        private readonly CircuitBreakerEngine $engine,
    ) {}

    public function releaseDueIfWorkHours(Workspace $workspace): int
    {
        $now = $this->telemetry->effectiveNow($workspace);
        $start = $workspace->work_start ?: '09:00';
        $end = $workspace->work_end ?: '18:00';
        $hm = $now->format('H:i');

        $within = $start <= $end ? ($hm >= $start && $hm <= $end) : ($hm >= $start || $hm <= $end);
        if (! $within) {
            return 0;
        }

        $dueTickets = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::QUEUED_DIGEST->value, TicketStatus::PARKED_CIRCUIT->value])
            ->where(function ($query): void {
                $query->whereNull('scheduled_release_at')
                    ->orWhere('scheduled_release_at', '<=', now());
            })
            ->get();

        foreach ($dueTickets as $ticket) {
            $this->engine->routeTicket($ticket);
        }

        return $dueTickets->count();
    }

    public function releaseAllNow(Workspace $workspace, ?User $actor = null): int
    {
        $now = $this->telemetry->effectiveNow($workspace);
        $start = $workspace->work_start ?: '09:00';
        $end = $workspace->work_end ?: '18:00';
        $hm = $now->format('H:i');

        if (! ($start <= $end ? ($hm >= $start && $hm <= $end) : ($hm >= $start || $hm <= $end))) {
            $workspace->update(['simulated_clock' => $start]);
        }

        $tickets = Ticket::where('workspace_id', $workspace->id)
            ->whereIn('status', [TicketStatus::QUEUED_DIGEST->value, TicketStatus::PARKED_CIRCUIT->value])
            ->get();

        foreach ($tickets as $ticket) {
            if ($actor !== null) {
                TicketEvent::create([
                    'ticket_id' => $ticket->id,
                    'actor_type' => 'lead',
                    'actor_name' => $actor->name,
                    'event_type' => 'digest_released',
                    'created_at' => now(),
                ]);
            }

            $this->engine->routeTicket($ticket);
        }

        return $tickets->count();
    }
}
