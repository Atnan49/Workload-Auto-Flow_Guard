<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Department;
use App\Models\Member;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookIntakeTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_rejects_invalid_secret_and_routes_valid_payload_using_workspace_simulated_clock(): void
    {
        config()->set('services.jev.api_key', '');

        $workspace = Workspace::factory()->create([
            'slug' => 'acme-webhook',
            'webhook_secret' => 'super-secret-token-123',
            'work_start' => '09:00',
            'work_end' => '18:00',
            'simulated_clock' => '22:30',
        ]);

        Member::factory()->create([
            'workspace_id' => $workspace->id,
            'department' => Department::CREATIVE,
            'skills' => ['banner', 'ui'],
        ]);

        // Missing or wrong secret -> 401
        $this->postJson('/api/webhooks/acme-webhook/intake', [
            'title' => 'Urgent ganti warna banner malam ini',
            'description' => 'Tolong ubah warna banner promo.',
            'ticket_type' => 'revision',
        ])->assertStatus(401);

        // Valid secret on simulated_clock = 22:30 -> THROTTLE -> queued_digest (201)
        $response = $this->withHeaders([
            'X-WafGuard-Secret' => 'super-secret-token-123',
        ])->postJson('/api/webhooks/acme-webhook/intake', [
            'title' => 'Urgent ganti warna banner malam ini',
            'description' => 'Tolong ubah warna banner promo.',
            'ticket_type' => 'revision',
            'reporter_name' => 'Webhook Bot',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('action', 'THROTTLE')
            ->assertJsonPath('status', 'queued_digest');

        $this->assertDatabaseHas('tickets', [
            'workspace_id' => $workspace->id,
            'tracking_code' => $response->json('tracking_code'),
            'status' => 'queued_digest',
        ]);
    }
}
