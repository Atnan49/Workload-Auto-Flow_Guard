<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\DecisionAction;
use App\Enums\DecisionSource;
use App\Enums\TicketStatus;
use App\Livewire\AuditLog;
use App\Livewire\AuthRegister;
use App\Livewire\ControlRoom;
use App\Livewire\CsDesk;
use App\Livewire\CustomerPortal;
use App\Livewire\FocusWorkspace;
use App\Livewire\TeamOnboarding;
use App\Livewire\TeamSettings;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\WafGuardTestAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FrontendUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_shows_architecture_without_leaking_tenant_data(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Workload')
            ->assertSee('Auto-Flow')
            ->assertSee('Bukan sekadar antrean tiket.')
            ->assertSee('Pakai portal kami, atau sambungkan website Anda.')
            ->assertSee('POST /api/webhooks/{slug}/intake')
            ->assertSee('Buka menu navigasi')
            ->assertSee('data-jev-buddy-3d', false)
            ->assertDontSee('NusaShop')
            ->assertDontSee('WAF-D001')
            ->assertDontSee('Demo Sandbox')
            ->assertDontSee('Masuk Control Room Demo')
            ->assertDontSee('WafGuard Ops');

        $this->get('/register')
            ->assertStatus(200)
            ->assertSee('Buat Akun & Workspace Tim')
            ->assertSee('Sudah punya akun workspace?')
            ->assertSee('Masuk ke Akun')
            ->assertDontSee('Masuk ke Akun Terdaftar');

        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Masuk ke Akun Terdaftar')
            ->assertSee('Belum punya workspace tim?')
            ->assertSee('Daftar Akun & Workspace')
            ->assertDontSee('Buat Akun & Workspace Tim')
            ->assertDontSee('Akun Simulasi NusaShop')
            ->assertDontSee('Demo Sandbox');
    }

    public function test_public_lapor_without_slug_shows_slug_picker_and_with_slug_submits_cleanly(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        $this->get('/lapor')
            ->assertStatus(200)
            ->assertSee('Masukkan Slug Portal Perusahaan')
            ->assertDontSee('WafGuard Ops');

        Livewire::test(CustomerPortal::class)
            ->set('portalSlugInput', $company->slug)
            ->call('openPortalBySlug')
            ->assertRedirect(route('portal', ['slug' => $company->slug]));

        $this->get('/lapor/'.$company->slug)
            ->assertStatus(200)
            ->assertSee('Portal Pelaporan Cerdas')
            ->assertSee('Belum Ada Tiket Dipilih')
            ->assertDontSee('Konfirmasi Tiket & Prioritas');

        Livewire::test(CustomerPortal::class, ['slug' => $company->slug])
            ->set('ticketType', 'incident')
            ->set('title', 'Pembayaran Virtual Account mengalami timeout')
            ->set('description', 'Pelanggan gagal menyelesaikan checkout di aplikasi.')
            ->set('reporterName', 'Pelanggan Uji')
            ->set('reporterContact', 'uji@example.test')
            ->call('submitReport')
            ->assertHasNoErrors()
            ->assertDontSee('active_load_pct')
            ->assertSee('Konfirmasi Tiket & Prioritas');

        $this->assertDatabaseHas('tickets', [
            'workspace_id' => $company->id,
            'title' => 'Pembayaran Virtual Account mengalami timeout',
        ]);
    }

    public function test_unauthenticated_guests_are_redirected_from_internal_pages_and_get_logout_is_blocked(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);

        foreach (['/onboarding', '/control-room', '/workspace', '/cs-desk', '/audit', '/settings'] as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }

        $this->get('/logout')->assertStatus(405);
    }

    public function test_authenticated_lead_can_access_all_empty_workspace_pages_and_rbac_blocks_members(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $memberUser = User::where('email', 'backend@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/onboarding')->assertStatus(200)->assertSee('Tambahkan Anggota Tim Pertama Anda');
        $this->get('/control-room')
            ->assertStatus(200)
            ->assertSee('Control Room Operasional')
            ->assertDontSee('Chaos Simulator')
            ->assertDontSee('Reset Demo');
        $this->get('/workspace')->assertStatus(200)->assertSee('Workspace Fokus Pribadi');
        $this->get('/cs-desk')->assertStatus(200)->assertSee('Meja Eskalasi & Triage CS');
        $this->get('/audit')->assertStatus(200)->assertSee('Audit Aliran Kerja & Digital Wellbeing');
        $this->get('/settings')->assertStatus(200)->assertSee('Ambang Batas & Kebijakan Auto-Flow');

        $csUser = User::where('email', 'cs@wafguard.my.id')->firstOrFail();

        $this->actingAs($memberUser)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/onboarding')->assertStatus(403);
        $this->get('/cs-desk')->assertStatus(403);
        $this->get('/settings')->assertStatus(403);
        $this->get('/control-room')->assertStatus(403);
        $this->get('/audit')->assertStatus(403);
        Livewire::test(ControlRoom::class)->assertForbidden();

        $this->actingAs($csUser)->withSession(['active_workspace_id' => $company->id]);
        Livewire::test(ControlRoom::class)
            ->call('releaseDigestNow')
            ->assertForbidden();
    }

    public function test_cross_workspace_idor_is_blocked_on_cs_desk_and_audit(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        $otherWorkspace = Workspace::factory()->create();
        $otherTicket = Ticket::factory()->create(['workspace_id' => $otherWorkspace->id]);
        $otherLog = DecisionLog::create([
            'workspace_id' => $otherWorkspace->id,
            'ticket_id' => $otherTicket->id,
            'decision_source' => DecisionSource::FALLBACK,
            'action' => DecisionAction::ALLOW,
            'critical_blocker_prob' => 0.1,
            'recovery_violation_prob' => 0.1,
            'cognitive_impact_score' => 20,
            'sticky_revision_prob' => 0.1,
            'confidence' => 0.9,
            'raw_response' => ['test' => true],
            'state_snapshot' => ['test' => true],
            'reason_summary' => 'Cross-workspace isolation fixture',
        ]);

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        Livewire::test(CsDesk::class)
            ->call('selectTicket', $otherTicket->id)
            ->assertNotFound();

        Livewire::test(AuditLog::class)
            ->call('inspectLog', $otherLog->id)
            ->assertNotFound();
    }

    public function test_email_registration_and_onboarding_create_workspace_and_member(): void
    {
        Livewire::test(AuthRegister::class)
            ->set('name', 'Rina Lead')
            ->set('companyName', 'Karya Digital')
            ->set('email', 'rina@karyadigital.id')
            ->set('password', 'password123')
            ->set('passwordConfirmation', 'password123')
            ->call('register')
            ->assertRedirect(route('onboarding'));

        $this->assertDatabaseHas('users', ['email' => 'rina@karyadigital.id', 'role' => 'lead']);
        $this->assertDatabaseHas('workspaces', ['name' => 'Karya Digital', 'is_demo' => false]);
        $this->assertAuthenticated();

        Livewire::test(TeamOnboarding::class)
            ->assertSet('memberPassword', '')
            ->set('memberName', 'Bima Dev')
            ->set('memberEmail', 'bima@karyadigital.id')
            ->set('memberPassword', 'secretpass1')
            ->set('department', 'IT')
            ->set('roleTitle', 'Backend Engineer')
            ->set('skillsInput', 'backend, api')
            ->call('addMember')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'bima@karyadigital.id', 'role' => 'member']);
    }

    public function test_control_room_override_focus_workspace_and_team_settings_work(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $backendUser = User::where('email', 'backend@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();
        $standby = Member::where('workspace_id', $company->id)->where('is_standby', true)->firstOrFail();

        $ticket = Ticket::factory()->create([
            'workspace_id' => $company->id,
            'assigned_member_id' => $backendUser->member->id,
            'status' => TicketStatus::ASSIGNED,
        ]);

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);
        Livewire::test(ControlRoom::class)
            ->call('openOverrideModal', $ticket->id)
            ->set('overrideMemberId', $standby->id)
            ->set('overrideReason', 'Prioritas koordinasi Lead untuk verifikasi langsung.')
            ->call('submitOverride')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('decision_logs', [
            'ticket_id' => $ticket->id,
            'override_reason' => 'Prioritas koordinasi Lead untuk verifikasi langsung.',
        ]);

        Livewire::test(TeamSettings::class)
            ->set('workStart', '08:30')
            ->set('workEnd', '17:30')
            ->set('amberThreshold', 60)
            ->set('redThreshold', 80)
            ->set('cooldownMinutes', 25)
            ->call('savePolicy')
            ->assertHasNoErrors();

        $this->assertSame(80, $company->fresh()->red_threshold);

        $this->actingAs($standby->user)->withSession(['active_workspace_id' => $company->id]);
        Livewire::test(FocusWorkspace::class)
            ->set('resolutionNote', 'Perbaikan gateway selesai.')
            ->call('completeTicket', $ticket->id)
            ->assertHasNoErrors();

        $this->assertSame('resolved', $ticket->fresh()->status->value);
    }

    public function test_audit_weekly_chart_shows_empty_state_then_computes_real_metrics_from_decision_logs(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        // Empty workspace shows honest empty state and zero hardcoded "-31%" or "2 Jam" values.
        $this->get('/audit')
            ->assertStatus(200)
            ->assertSee('Belum ada data keputusan dalam 7 hari terakhir')
            ->assertSee('0 Jam Terselamatkan')
            ->assertDontSee('Rata-rata -31% interupsi');

        $ticketA = Ticket::factory()->create(['workspace_id' => $company->id]);
        $ticketB = Ticket::factory()->create(['workspace_id' => $company->id]);

        DecisionLog::create([
            'workspace_id' => $company->id,
            'ticket_id' => $ticketA->id,
            'decision_source' => DecisionSource::JEV,
            'action' => DecisionAction::ALLOW,
            'critical_blocker_prob' => 0.1,
            'recovery_violation_prob' => 0.1,
            'cognitive_impact_score' => 40,
            'sticky_revision_prob' => 0.1,
            'confidence' => 0.85,
            'raw_response' => ['test' => true],
            'state_snapshot' => [
                'members' => [
                    ['id' => 1, 'active_load_pct' => 20],
                ],
            ],
            'reason_summary' => 'Beban aman.',
        ]);

        DecisionLog::create([
            'workspace_id' => $company->id,
            'ticket_id' => $ticketB->id,
            'decision_source' => DecisionSource::JEV,
            'action' => DecisionAction::THROTTLE,
            'critical_blocker_prob' => 0.05,
            'recovery_violation_prob' => 0.88,
            'cognitive_impact_score' => 60,
            'sticky_revision_prob' => 0.1,
            'confidence' => 0.91,
            'raw_response' => ['test' => true],
            'state_snapshot' => [
                'members' => [
                    ['id' => 1, 'active_load_pct' => 60],
                ],
            ],
            'reason_summary' => 'Ditahan ke Morning Digest.',
        ]);

        // 1 of 2 decisions protected => -50% interupsi ditahan, 2 Jam Terselamatkan, peak 96%, after protection 60%.
        $this->get('/audit')
            ->assertStatus(200)
            ->assertDontSee('Belum ada data keputusan dalam 7 hari terakhir')
            ->assertSee('-50% interupsi ditahan')
            ->assertSee('2 Jam Terselamatkan')
            ->assertSee('Beban Puncak 96%')
            ->assertSee('Setelah Proteksi Jev 60%')
            ->assertSee('100.0%');

        // Overriding ticketA makes 1 of 2 AI decisions agreed (50.0%, 1/2), not 2/3.
        $standby = Member::where('workspace_id', $company->id)->where('is_standby', true)->firstOrFail();
        DecisionLog::create([
            'workspace_id' => $company->id,
            'ticket_id' => $ticketA->id,
            'decision_source' => DecisionSource::FALLBACK,
            'action' => DecisionAction::ALLOW,
            'target_member_id' => $standby->id,
            'critical_blocker_prob' => 0.9,
            'recovery_violation_prob' => 0.1,
            'cognitive_impact_score' => 40,
            'sticky_revision_prob' => 0.1,
            'confidence' => 1.0,
            'raw_response' => ['source' => 'manual_override'],
            'state_snapshot' => ['override' => true],
            'reason_summary' => 'Manual Override oleh Lead.',
            'overridden_by_user_id' => $lead->id,
            'override_reason' => 'Override test',
            'overridden_at' => now(),
        ]);

        $this->get('/audit')
            ->assertStatus(200)
            ->assertSee('50.0%')
            ->assertSee('1/2');
    }

    public function test_authenticated_landing_shows_workspace_cta_and_5_minute_idle_timeout_expires_session(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        // Within 5-minute window: landing shows Workspace button instead of Masuk, and /login auto-redirects.
        $this->actingAs($lead)->withSession([
            'active_workspace_id' => $company->id,
            'auth_last_activity_at' => now()->subMinutes(3)->timestamp,
        ]);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Buka Workspace')
            ->assertSee('Workspace')
            ->assertDontSee('Buat Workspace');

        $this->get('/login')->assertRedirect(route('control-room'));

        // After 5+ minutes idle: session expires, protected routes redirect to /login, landing reverts to Masuk.
        $this->actingAs($lead)->withSession([
            'active_workspace_id' => $company->id,
            'auth_last_activity_at' => now()->subMinutes(6)->timestamp,
        ]);

        $this->get('/control-room')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Masuk')
            ->assertSee('Buat Workspace');
    }

    public function test_custom_non_it_categories_normalize_and_filter_dynamically(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        Livewire::test(TeamSettings::class)
            ->call('openCreateMember')
            ->set('memberName', 'Sinta Apoteker')
            ->set('memberDepartment', 'Farmasi')
            ->set('memberRoleTitle', 'Apoteker Penanggung Jawab')
            ->set('memberSkills', 'resep, obat, stok vaksin')
            ->set('provisionAccount', false)
            ->call('saveMember')
            ->assertHasNoErrors();

        Livewire::test(TeamSettings::class)
            ->call('openCreateMember')
            ->set('memberName', 'Rafi Asisten')
            ->set('memberDepartment', '  farmasi  ')
            ->set('memberRoleTitle', 'Asisten Apoteker')
            ->set('memberSkills', 'racik, etiket')
            ->set('provisionAccount', false)
            ->call('saveMember')
            ->assertHasNoErrors();

        $this->assertSame(
            ['Farmasi', 'Farmasi'],
            Member::where('workspace_id', $company->id)
                ->whereIn('name', ['Sinta Apoteker', 'Rafi Asisten'])
                ->orderBy('id')
                ->pluck('department')
                ->all()
        );

        Livewire::test(ControlRoom::class)
            ->assertSee('Farmasi')
            ->set('divisionFilter', 'Farmasi')
            ->assertSee('Sinta Apoteker')
            ->assertSee('Rafi Asisten')
            ->assertDontSee('Nadia Permata');

        $this->get('/audit')
            ->assertStatus(200)
            ->assertSee('Semua Kategori')
            ->assertSee('Farmasi');
    }
}
