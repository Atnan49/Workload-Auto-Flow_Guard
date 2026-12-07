<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DecisionLog;
use App\Models\Workspace;
use App\Services\ChaosSimulatorService;
use Database\Seeders\WafGuardDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChaosSimulatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_chaos_simulator_runs_all_presets_and_records_decisions(): void
    {
        config()->set('services.jev.api_key', '');
        $this->seed(WafGuardDemoSeeder::class);

        $company = Workspace::where('slug', 'nusashop')->firstOrFail();
        $simulator = app(ChaosSimulatorService::class);

        $nightLogs = $simulator->runPreset($company, 'night_storm');
        $this->assertCount(2, $nightLogs);
        $this->assertSame('22:30', $company->fresh()->simulated_clock);

        $dayLogs = $simulator->runPreset($company->fresh(), 'daytime_deep_focus');
        $this->assertCount(1, $dayLogs);
        $this->assertSame('10:30', $company->fresh()->simulated_clock);

        $this->assertGreaterThanOrEqual(3, DecisionLog::where('workspace_id', $company->id)->count());
    }
}
