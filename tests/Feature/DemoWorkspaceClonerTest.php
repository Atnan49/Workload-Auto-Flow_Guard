<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Workspace;
use App\Services\DemoWorkspaceCloner;
use Database\Seeders\WafGuardDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Str;
use Tests\TestCase;

class DemoWorkspaceClonerTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_sessions_receive_isolated_demo_workspaces_and_prunes_stale_clones(): void
    {
        $this->seed(WafGuardDemoSeeder::class);

        $staleClone = Workspace::factory()->create([
            'slug' => 'demo-stale01',
            'is_demo' => true,
            'demo_template' => false,
            'created_at' => now()->subHours(26),
        ]);

        $cloner = app(DemoWorkspaceCloner::class);

        $sessionA = new Store('wafguard_a', new ArraySessionHandler(10), Str::random(40));
        $wsA = $cloner->resolveOrCloneForSession($sessionA);

        $sessionB = new Store('wafguard_b', new ArraySessionHandler(10), Str::random(40));
        $wsB = $cloner->resolveOrCloneForSession($sessionB);

        $this->assertNotSame($wsA->id, $wsB->id);
        $this->assertNotSame($wsA->slug, $wsB->slug);
        $this->assertTrue($wsA->is_demo);
        $this->assertFalse($wsA->demo_template);
        $this->assertGreaterThanOrEqual(5, $wsA->members()->count());
        $this->assertDatabaseMissing('workspaces', ['id' => $staleClone->id]);

        $wsA->update(['simulated_clock' => '22:30']);
        $this->assertNull($wsB->fresh()->simulated_clock);

        $reset = $cloner->resetDemoWorkspace($wsA->fresh());
        $this->assertNull($reset->simulated_clock);
        $this->assertSame($wsA->id, $reset->id);
    }
}
