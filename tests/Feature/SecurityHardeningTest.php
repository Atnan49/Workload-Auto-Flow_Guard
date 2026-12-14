<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\MemberAvailability;
use App\Livewire\AuditLog;
use App\Livewire\AuthLogin;
use App\Livewire\CustomerPortal;
use App\Livewire\TeamSettings;
use App\Models\DecisionLog;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\WafGuardTestAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_http_security_headers_are_attached_to_responses(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_auth_login_rate_limits_after_five_failed_attempts(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        RateLimiter::clear('wafguard-login:lead@wafguard.my.id|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            Livewire::test(AuthLogin::class)
                ->set('loginEmail', 'lead@wafguard.my.id')
                ->set('loginPassword', 'wrong-password')
                ->call('login')
                ->assertHasErrors(['loginEmail']);
        }

        Livewire::test(AuthLogin::class)
            ->set('loginEmail', 'lead@wafguard.my.id')
            ->set('loginPassword', 'WafGuard#2026')
            ->call('login')
            ->assertHasErrors(['loginEmail']);

        $this->assertGuest();
    }

    public function test_customer_portal_submit_rate_limits_rapid_submissions(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();
        RateLimiter::clear('wafguard-portal-submit:127.0.0.1');

        for ($i = 0; $i < 10; $i++) {
            Livewire::test(CustomerPortal::class, ['slug' => $company->slug])
                ->set('ticketType', 'bug')
                ->set('title', "Laporan gangguan cepat #{$i}")
                ->set('description', 'Deskripsi pengujian rate limit portal.')
                ->set('reporterName', 'Penguji')
                ->call('submitReport')
                ->assertHasNoErrors();
        }

        Livewire::test(CustomerPortal::class, ['slug' => $company->slug])
            ->set('ticketType', 'bug')
            ->set('title', 'Laporan ke-11 harus ditahan')
            ->set('description', 'Deskripsi pengujian rate limit portal.')
            ->set('reporterName', 'Penguji')
            ->call('submitReport')
            ->assertHasErrors(['title']);
    }

    public function test_audit_csv_export_neutralizes_formula_injection(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();
        $ticket = Ticket::factory()->create(['workspace_id' => $company->id]);

        DecisionLog::create([
            'workspace_id' => $company->id,
            'ticket_id' => $ticket->id,
            'decision_source' => DecisionSource::FALLBACK,
            'action' => DecisionAction::ALLOW,
            'critical_blocker_prob' => 0.2,
            'recovery_violation_prob' => 0.1,
            'cognitive_impact_score' => 20,
            'sticky_revision_prob' => 0.1,
            'confidence' => 0.9,
            'raw_response' => ['test' => true],
            'state_snapshot' => ['test' => true],
            'reason_summary' => '=CMD|\'/C calc\'!A0',
        ]);

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        $component = Livewire::test(AuditLog::class)->call('exportCsv');
        $response = $component->effects['download'] ?? null;
        $this->assertNotNull($response);

        $csv = base64_decode((string) $response['content']);
        $this->assertStringContainsString("'=CMD|", $csv);
    }

    public function test_team_settings_guards_self_delete_detects_jev_key_and_ticket_code_length(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        config()->set('services.jev.api_key', 'live-secret-key');
        config()->set('services.jev.provider', 'typesafe');

        Livewire::test(TeamSettings::class)
            ->assertSee('TypeSafe Jev Live')
            ->call('deleteMember', $lead->member->id)
            ->assertSee('tidak dapat dihapus');

        $this->assertDatabaseHas('members', ['id' => $lead->member->id]);

        $code = Ticket::generateTrackingCode();
        $this->assertMatchesRegularExpression('/^WAF-[A-Z0-9]{6}$/', $code);
    }

    public function test_team_settings_masks_webhook_secret_validates_time_and_resets_member_availability(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $backendUser = User::where('email', 'backend@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        $backendUser->member->update([
            'availability_status' => MemberAvailability::SICK,
            'availability_note' => 'Demam tinggi',
            'circuit_state' => \App\Enums\CircuitState::OPEN,
        ]);

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        Livewire::test(TeamSettings::class)
            ->assertSee('/lapor/wafguard-ops')
            ->assertSee('Sedang Sakit')
            ->assertSee('Demam tinggi')
            ->assertDontSee($company->webhook_secret)
            ->call('revealWebhookSecret')
            ->assertSee($company->webhook_secret)
            ->call('hideWebhookSecret')
            ->assertDontSee($company->webhook_secret)
            ->set('workStart', '99:99')
            ->call('savePolicy')
            ->assertHasErrors(['workStart'])
            ->call('resetMemberAvailability', $backendUser->member->id)
            ->assertSee('dikembalikan ke Siap Bekerja');

        $this->assertSame(MemberAvailability::AVAILABLE, $backendUser->member->fresh()->availability_status);
        $this->assertNull($backendUser->member->fresh()->availability_note);
        $this->assertSame(\App\Enums\CircuitState::CLOSED, $backendUser->member->fresh()->circuit_state);
    }
}
