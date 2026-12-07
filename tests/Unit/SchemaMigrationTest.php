<?php

namespace Tests\Unit;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\Department;
use App\Enums\TicketSource;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use App\Enums\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_wafguard_tables_and_required_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['id', 'name', 'email', 'role']));
        $this->assertTrue(Schema::hasColumns('workspaces', [
            'id', 'owner_user_id', 'slug', 'is_demo', 'demo_template',
            'simulated_clock', 'work_start', 'work_end', 'amber_threshold',
            'red_threshold', 'cooldown_minutes', 'webhook_secret',
        ]));
        $this->assertTrue(Schema::hasColumns('members', [
            'id', 'workspace_id', 'user_id', 'department', 'skills',
            'active_load_pct', 'circuit_state', 'deep_focus_until',
            'cooldown_until', 'circuit_tripped_until', 'protected_count',
        ]));
        $this->assertTrue(Schema::hasColumns('tickets', [
            'id', 'workspace_id', 'tracking_code', 'parent_ticket_id',
            'status', 'assigned_member_id', 'cognitive_weight',
        ]));
        $this->assertTrue(Schema::hasColumns('ticket_events', [
            'id', 'ticket_id', 'actor_type', 'actor_name', 'event_type', 'metadata',
        ]));
        $this->assertTrue(Schema::hasColumns('decision_logs', [
            'id', 'workspace_id', 'ticket_id', 'decision_source', 'action',
            'confidence', 'raw_response', 'state_snapshot', 'overridden_by_user_id',
        ]));
    }

    public function test_domain_enums_expose_expected_cases_and_reporter_labels(): void
    {
        $this->assertCount(3, UserRole::cases());
        $this->assertCount(5, Department::cases());
        $this->assertCount(3, CircuitState::cases());
        $this->assertCount(4, TicketSource::cases());
        $this->assertCount(5, TicketType::cases());
        $this->assertCount(10, TicketStatus::cases());
        $this->assertCount(5, DecisionAction::cases());
        $this->assertCount(2, DecisionSource::cases());

        $this->assertSame('Laporan diterima', TicketStatus::INTAKE->labelPelapor());
        $this->assertSame('Sudah ditugaskan kepada tim terkait', TicketStatus::ASSIGNED->labelPelapor());
    }
}
