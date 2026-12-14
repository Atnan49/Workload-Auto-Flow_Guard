<?php

namespace Tests\Unit;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\WafGuardTestAccountsSeeder;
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

    public function test_seeder_creates_four_clean_test_accounts_without_dummy_tickets_and_is_idempotent(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $this->seed(WafGuardTestAccountsSeeder::class);

        $company = Workspace::where('slug', 'wafguard-ops')->where('is_demo', false)->firstOrFail();

        $this->assertSame(4, User::count());
        $this->assertSame(4, $company->members()->count());
        $this->assertSame(0, Ticket::count());
        $this->assertSame(0, DecisionLog::count());

        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $cs = User::where('email', 'cs@wafguard.my.id')->firstOrFail();
        $backend = User::where('email', 'backend@wafguard.my.id')->firstOrFail();
        $standby = User::where('email', 'standby@wafguard.my.id')->firstOrFail();

        $this->assertSame(UserRole::LEAD, $lead->role);
        $this->assertSame(UserRole::CS, $cs->role);
        $this->assertSame(UserRole::MEMBER, $backend->role);
        $this->assertSame(UserRole::MEMBER, $standby->role);

        $this->assertSame($lead->id, $company->owner_user_id);
        $this->assertNotNull($lead->member);
        $this->assertNotNull($cs->member);
        $this->assertNotNull($backend->member);
        $this->assertTrue($standby->member->is_standby);
        $this->assertNotNull($company->webhook_secret);
    }
}
