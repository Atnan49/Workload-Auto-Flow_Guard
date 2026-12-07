<?php

namespace Tests\Unit;

use App\Enums\CircuitState;
use App\Enums\DecisionAction;
use App\Enums\Department;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\WafGuardDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WafGuardModelSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_factories_and_relationships_work_cleanly(): void
    {
        $owner = User::factory()->create(['role' => UserRole::LEAD]);
        $workspace = Workspace::factory()->create(['owner_user_id' => $owner->id]);
        $member = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'late_night_count_48h' => 1,
            'protected_count' => 2,
        ]);
        $parent = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'assigned_member_id' => $member->id,
            'status' => TicketStatus::IN_PROGRESS,
        ]);
        $revision = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'parent_ticket_id' => $parent->id,
        ]);
        $standaloneMember = Member::factory()->create();

        TicketEvent::create([
            'ticket_id' => $parent->id,
            'actor_type' => 'system',
            'actor_name' => 'Jev',
            'event_type' => 'routed',
            'metadata' => ['source' => 'unit_test'],
        ]);

        $this->assertSame($owner->id, $workspace->owner->id);
        $this->assertSame(1, $workspace->members()->count());
        $this->assertSame(2, $workspace->tickets()->count());
        $this->assertSame($parent->id, $revision->parentTicket->id);
        $this->assertCount(1, $parent->events);
        $this->assertIsInt($member->late_night_count_48h);
        $this->assertIsInt($member->protected_count);
        $this->assertSame(CircuitState::CLOSED, $standaloneMember->circuit_state);
        $this->assertStringStartsWith('WAF-', Ticket::generateTrackingCode());
    }

    public function test_seeder_creates_consistent_cross_division_data_and_is_idempotent(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $this->seed(WafGuardDemoSeeder::class);

        $template = Workspace::where('demo_template', true)->firstOrFail();
        $company = Workspace::where('slug', 'nusashop')->where('is_demo', false)->firstOrFail();

        $this->assertSame(6, $template->members()->count());
        $this->assertSame(6, $company->members()->count());

        foreach (Department::cases() as $department) {
            $this->assertTrue(
                $company->members()->where('department', $department->value)->exists(),
                "Missing department {$department->value}"
            );
        }

        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $cs = User::where('email', 'cs@nusashop.test')->firstOrFail();
        $budi = User::where('email', 'budi@nusashop.test')->firstOrFail();

        $this->assertSame(UserRole::LEAD, $lead->role);
        $this->assertSame(UserRole::CS, $cs->role);
        $this->assertSame(UserRole::MEMBER, $budi->role);
        $this->assertNotNull($lead->member);
        $this->assertNotNull($cs->member);
        $this->assertNotNull($budi->member);
        $this->assertNotNull($company->webhook_secret);

        $allowLogs = DecisionLog::where('workspace_id', $company->id)
            ->where('action', DecisionAction::ALLOW->value)
            ->get();

        $this->assertNotEmpty($allowLogs);
        foreach ($allowLogs as $log) {
            $this->assertNull($log->protected_member_id);
        }

        $andi = $company->members()->where('name', 'Andi')->firstOrFail();
        $inProgressTicket = Ticket::where('tracking_code', 'WAF-N001')->firstOrFail();
        $this->assertSame(39, $andi->active_load_pct);
        $this->assertNotNull($inProgressTicket->started_at);
    }
}
