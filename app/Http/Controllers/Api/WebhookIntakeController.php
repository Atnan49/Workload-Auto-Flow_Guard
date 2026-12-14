<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Http\Controllers\Controller;
use App\Http\Requests\WebhookIntakeRequest;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\Workspace;
use App\Services\CircuitBreakerEngine;
use Illuminate\Http\JsonResponse;

class WebhookIntakeController extends Controller
{
    public function __invoke(
        WebhookIntakeRequest $request,
        string $slug,
        CircuitBreakerEngine $engine,
    ): JsonResponse {
        $workspace = Workspace::where('slug', $slug)->firstOrFail();

        $providedSecret = (string) $request->header('X-WafGuard-Secret', '');
        if ($providedSecret === '' || ! hash_equals((string) $workspace->webhook_secret, $providedSecret)) {
            return response()->json(['message' => 'Invalid webhook secret.'], 401);
        }

        $validated = $request->validated();

        $parentTicketId = null;
        if (! empty($validated['parent_tracking_code'])) {
            $parentTicketId = Ticket::where('workspace_id', $workspace->id)
                ->where('tracking_code', strtoupper(trim((string) $validated['parent_tracking_code'])))
                ->value('id');
        }

        $ticket = Ticket::create([
            'workspace_id' => $workspace->id,
            'tracking_code' => Ticket::generateTrackingCode(),
            'source' => TicketSource::WEBHOOK,
            'ticket_type' => TicketType::from($validated['ticket_type'] ?? TicketType::BUG->value),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'reporter_name' => $validated['reporter_name'] ?? 'Webhook Integration',
            'reporter_contact' => $validated['reporter_contact'] ?? null,
            'parent_ticket_id' => $parentTicketId,
            'status' => TicketStatus::INTAKE,
            'cognitive_weight' => 2,
        ]);

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_type' => 'system',
            'actor_name' => 'Inbound Webhook',
            'event_type' => 'intake_webhook',
            'created_at' => now(),
        ]);

        $decision = $engine->routeTicket($ticket);
        $freshTicket = $ticket->fresh(['assignedMember']);

        return response()->json([
            'tracking_code' => $freshTicket->tracking_code,
            'status' => $freshTicket->status->value,
            'action' => $decision->action->value,
            'decision_source' => $decision->decision_source->value,
            'assigned_member' => $freshTicket->assignedMember?->name,
            'confidence' => $decision->confidence,
            'reason_summary' => $decision->reason_summary,
        ], 201);
    }
}
