<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\CircuitState;
use App\Enums\TicketStatus;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\Workspace;
use App\Services\TelemetryCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelemetryCalculatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_computes_cognitive_load_and_keeps_tripped_circuit_open_until_cooldown_ends(): void
    {
        $calculator = app(TelemetryCalculator::class);
        $now = CarbonImmutable::parse('2026-12-07 10:30:00');

        $workspace = Workspace::factory()->create([
            'work_start' => '09:00',
            'work_end' => '18:00',
            'amber_threshold' => 65,
            'red_threshold' => 85,
            'simulated_clock' => '22:30',
        ]);

        $effective = $calculator->effectiveNow($workspace, $now);
        $this->assertSame('22:30', $effective->format('H:i'));

        $member = Member::factory()->create([
            'workspace_id' => $workspace->id,
            'late_night_count_48h' => 1,
            'deep_focus_until' => $now->addMinutes(30),
        ]);

        Ticket::factory()->create([
            'workspace_id' => $workspace->id,
            'assigned_member_id' => $member->id,
            'cognitive_weight' => 4,
            'status' => TicketStatus::ASSIGNED,
        ]);

        // Load = wip(4*12=48) + deep_focus(15) + late_night(1*10=10) = 73 -> HALF-OPEN (65..84)
        $recomputed = $calculator->recomputeMember($member, $now);
        $this->assertSame(73, $recomputed->active_load_pct);
        $this->assertSame(CircuitState::HALF_OPEN, $recomputed->circuit_state);
        $this->assertFalse($calculator->isWithinWorkHours($workspace, $recomputed, $effective));

        // Sticky circuit trip keeps state OPEN even with 0 WIP until circuit_tripped_until passes
        Ticket::where('assigned_member_id', $member->id)->delete();
        $member->update([
            'deep_focus_until' => null,
            'late_night_count_48h' => 0,
            'circuit_tripped_until' => $now->addMinutes(20),
        ]);

        $tripped = $calculator->recomputeMember($member->fresh(), $now);
        $this->assertSame(0, $tripped->active_load_pct);
        $this->assertSame(CircuitState::OPEN, $tripped->circuit_state);

        // Once tripped cooldown expires, circuit returns to CLOSED
        $recovered = $calculator->recomputeMember($tripped, $now->addMinutes(25));
        $this->assertSame(CircuitState::CLOSED, $recovered->circuit_state);
    }
}
