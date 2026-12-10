<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\MemberAvailability;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Livewire\FocusWorkspace;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use App\Services\CircuitBreakerEngine;
use Database\Seeders\WafGuardTestAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MemberAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_report_sick_and_engine_routes_new_tickets_away_from_them(): void
    {
        config(['services.jev.api_key' => '']);
        $this->seed(WafGuardTestAccountsSeeder::class);

        $workspace = Workspace::where('slug', 'wafguard-ops')->firstOrFail();
        $workspace->update(['simulated_clock' => '10:30']);

        $backendUser = User::where('email', 'backend@wafguard.my.id')->firstOrFail();
        $backendMember = $backendUser->member;
        $standbyMember = Member::where('workspace_id', $workspace->id)->where('is_standby', true)->firstOrFail();

        $this->actingAs($backendUser)->withSession(['active_workspace_id' => $workspace->id]);

        Livewire::test(FocusWorkspace::class)
            ->set('availabilityStatus', MemberAvailability::SICK->value)
            ->set('availabilityNote', 'Sedang demam tinggi, izin istirahat hari ini.')
            ->call('updateAvailability')
            ->assertHasNoErrors();

        $backendMember->refresh();
        $this->assertSame(MemberAvailability::SICK, $backendMember->availability_status);
        $this->assertSame('Sedang demam tinggi, izin istirahat hari ini.', $backendMember->availability_note);
        $this->assertSame(CircuitState::OPEN, $backendMember->circuit_state);

        // Control Room shows the sick status and note to the team.
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $this->actingAs($lead)->withSession(['active_workspace_id' => $workspace->id]);
        $this->get('/control-room')
            ->assertStatus(200)
            ->assertSee('Sedang Sakit')
            ->assertSee('Sedang demam tinggi, izin istirahat hari ini.');

        // Incoming IT bug must skip the sick Backend Engineer and assign to the healthy available IT Standby.
        $ticket = Ticket::create([
            'workspace_id' => $workspace->id,
            'tracking_code' => Ticket::generateTrackingCode(),
            'source' => TicketSource::CUSTOMER_PORTAL,
            'ticket_type' => TicketType::BUG,
            'title' => 'API checkout mengalami timeout',
            'description' => 'Database query produk lambat saat diakses.',
            'reporter_name' => 'Pelanggan',
            'status' => TicketStatus::INTAKE,
            'cognitive_weight' => 3,
        ]);

        app(CircuitBreakerEngine::class)->routeTicket($ticket);
        $ticket->refresh();

        $this->assertSame($standbyMember->id, $ticket->assigned_member_id);
        $this->assertNotSame($backendMember->id, $ticket->assigned_member_id);

        // Employee recovers and marks themselves available again -> circuit returns to CLOSED.
        $this->actingAs($backendUser)->withSession(['active_workspace_id' => $workspace->id]);
        Livewire::test(FocusWorkspace::class)
            ->set('availabilityStatus', MemberAvailability::AVAILABLE->value)
            ->call('updateAvailability')
            ->assertHasNoErrors();

        $backendMember->refresh();
        $this->assertSame(MemberAvailability::AVAILABLE, $backendMember->availability_status);
        $this->assertNull($backendMember->availability_note);
        $this->assertSame(CircuitState::CLOSED, $backendMember->circuit_state);
    }

    public function test_when_all_members_are_unavailable_non_critical_is_throttled_and_critical_escalates(): void
    {
        config(['services.jev.api_key' => '']);
        $this->seed(WafGuardTestAccountsSeeder::class);

        $workspace = Workspace::where('slug', 'wafguard-ops')->firstOrFail();
        $workspace->update(['simulated_clock' => '11:00']);

        Member::where('workspace_id', $workspace->id)->update([
            'availability_status' => MemberAvailability::UNAVAILABLE->value,
            'circuit_state' => CircuitState::OPEN->value,
        ]);

        $engine = app(CircuitBreakerEngine::class);

        $routineTicket = Ticket::create([
            'workspace_id' => $workspace->id,
            'tracking_code' => Ticket::generateTrackingCode(),
            'source' => TicketSource::CUSTOMER_PORTAL,
            'ticket_type' => TicketType::REVISION,
            'title' => 'Ganti teks banner promo',
            'description' => 'Perbaiki typo warna banner halaman depan.',
            'reporter_name' => 'Marketing',
            'status' => TicketStatus::INTAKE,
            'cognitive_weight' => 1,
        ]);

        $routineLog = $engine->routeTicket($routineTicket);
        $routineTicket->refresh();
        $this->assertNull($routineTicket->assigned_member_id);
        $this->assertSame(DecisionAction::THROTTLE, $routineLog->action);
        $this->assertSame(TicketStatus::QUEUED_DIGEST, $routineTicket->status);

        $criticalTicket = Ticket::create([
            'workspace_id' => $workspace->id,
            'tracking_code' => Ticket::generateTrackingCode(),
            'source' => TicketSource::CUSTOMER_PORTAL,
            'ticket_type' => TicketType::INCIDENT,
            'title' => 'Server pembayaran down error 500',
            'description' => 'Checkout gagal total untuk semua pelanggan.',
            'reporter_name' => 'Operasional',
            'status' => TicketStatus::INTAKE,
            'cognitive_weight' => 4,
        ]);

        $criticalLog = $engine->routeTicket($criticalTicket);
        $criticalTicket->refresh();
        $this->assertNull($criticalTicket->assigned_member_id);
        $this->assertSame(DecisionAction::ESCALATE_LEAD, $criticalLog->action);
        $this->assertSame(TicketStatus::ESCALATED_LEAD, $criticalTicket->status);
    }
}
