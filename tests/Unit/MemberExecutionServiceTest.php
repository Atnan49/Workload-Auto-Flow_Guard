<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\DecisionAction;
use App\Enums\Department;
use App\Enums\TicketStatus;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use App\Services\MemberExecutionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberExecutionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_focus_completion_applies_cooldown_on_heavy_ticket_and_releases_break_queue(): void
    {
        $workspace = Workspace::factory()->create([
            'simulated_clock' => '10:30',
            'cooldown_minutes' => 30,
        ]);
        $member = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
        ]);
        $peer = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'active_load_pct' => 10,
        ]);

        $heavy = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'assigned_member_id' => $member->id,
            'status' => TicketStatus::ASSIGNED,
            'cognitive_weight' => 4,
        ]);
        $breakTask = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'assigned_member_id' => $member->id,
            'status' => TicketStatus::QUEUED_BREAK,
            'cognitive_weight' => 1,
        ]);

        $service = app(MemberExecutionService::class);
        $service->startFocus($heavy, $member);

        $this->assertSame(TicketStatus::IN_PROGRESS, $heavy->fresh()->status);
        $this->assertNotNull($member->fresh()->deep_focus_until);

        $service->completeTicket($heavy->fresh(), $member->fresh(), 'Selesai diperbaiki.');
        $this->assertSame(TicketStatus::RESOLVED, $heavy->fresh()->status);
        $this->assertNotNull($member->fresh()->cooldown_until);

        $releasedCount = $service->endFocusAndReleaseBreakQueue($member->fresh());
        $this->assertSame(1, $releasedCount);
        $this->assertSame(TicketStatus::ASSIGNED, $breakTask->fresh()->status);

        // Request help reroutes to healthy peer
        $helpLog = $service->requestHelp($breakTask->fresh(), $member->fresh());
        $this->assertSame(DecisionAction::REROUTE, $helpLog->action);
        $this->assertSame($peer->id, $breakTask->fresh()->assigned_member_id);
    }

    public function test_request_help_does_not_dump_across_departments_and_after_hours_completion_increments_late_night_count(): void
    {
        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'simulated_clock' => '22:30',
            'red_threshold' => 85,
        ]);

        $itMember = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::IT,
            'late_night_count_48h' => 0,
        ]);
        $csMember = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::CS,
            'active_load_pct' => 0,
        ]);

        $ticket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'assigned_member_id' => $itMember->id,
            'status' => TicketStatus::ASSIGNED,
            'cognitive_weight' => 3,
        ]);

        $service = app(MemberExecutionService::class);
        $log = $service->requestHelp($ticket, $itMember);
        $this->assertSame(DecisionAction::ESCALATE_LEAD, $log->action);
        $this->assertNotSame($csMember->id, $ticket->fresh()->assigned_member_id);

        $afterHoursTicket = Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'assigned_member_id' => $itMember->id,
            'status' => TicketStatus::IN_PROGRESS,
            'cognitive_weight' => 2,
        ]);
        $service->completeTicket($afterHoursTicket, $itMember->fresh(), 'Fixed emergency.');
        $this->assertSame(1, $itMember->fresh()->late_night_count_48h);
    }
}
