<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\AuditLog;
use App\Livewire\AuthRegister;
use App\Livewire\ControlRoom;
use App\Livewire\CsDesk;
use App\Livewire\CustomerPortal;
use App\Livewire\FocusWorkspace;
use App\Livewire\TeamSettings;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\WafGuardDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FrontendUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_landing_and_portal_do_not_expose_demo_sandbox_or_other_customer_tickets(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('WafGuard')
            ->assertDontSee('Masuk Control Room Demo')
            ->assertDontSee('Demo Sandbox');

        $this->get('/register')->assertStatus(200)->assertSee('Buat Akun & Workspace Tim');
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke Akun Terdaftar')->assertDontSee('Demo Sandbox');

        // /lapor/{slug} without ?kode= must NOT leak existing tickets in the workspace
        $this->get('/lapor/'.$company->slug)
            ->assertStatus(200)
            ->assertSee('Portal Pelaporan Cerdas')
            ->assertSee('Belum Ada Tiket Dipilih')
            ->assertDontSee('Konfirmasi Tiket & Prioritas')
            ->assertDontSee('WAF-N001')
            ->assertDontSee('Checkout gagal memproses pembayaran');
    }

    public function test_unauthenticated_guests_are_redirected_from_internal_pages_and_get_logout_is_blocked(): void
    {
        $this->seed(WafGuardDemoSeeder::class);

        foreach (['/onboarding', '/control-room', '/workspace', '/cs-desk', '/audit', '/settings'] as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }

        $this->get('/logout')->assertStatus(405);
    }

    public function test_authenticated_lead_can_access_all_workspace_pages_and_rbac_blocks_members(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $memberUser = User::where('email', 'budi@nusashop.test')->firstOrFail();
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/onboarding')->assertStatus(200)->assertSee('Tambahkan Anggota Tim Pertama Anda');
        $this->get('/control-room')->assertStatus(200)->assertSee('Control Room Operasional');
        $this->get('/workspace')->assertStatus(200)->assertSee('Workspace Fokus Pribadi');
        $this->get('/cs-desk')->assertStatus(200)->assertSee('Meja Eskalasi & Triage CS');
        $this->get('/audit')->assertStatus(200)->assertSee('Audit Aliran Kerja & Digital Wellbeing');
        $this->get('/settings')->assertStatus(200)->assertSee('Ambang Batas & Kebijakan Auto-Flow');

        $this->actingAs($memberUser)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/onboarding')->assertStatus(403);
        $this->get('/cs-desk')->assertStatus(403);
        $this->get('/settings')->assertStatus(403);

        Livewire::test(ControlRoom::class)
            ->call('setSimulatedClock', '22:30')
            ->assertForbidden();

        Livewire::test(ControlRoom::class)
            ->call('triggerChaos', 'night_storm')
            ->assertForbidden();
    }

    public function test_cross_workspace_idor_is_blocked_on_cs_desk_and_audit(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();
        $otherWorkspace = Workspace::where('id', '!=', $company->id)->firstOrFail();

        $otherTicket = Ticket::where('workspace_id', $otherWorkspace->id)->firstOrFail();
        $otherLog = DecisionLog::where('workspace_id', $otherWorkspace->id)->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        Livewire::test(CsDesk::class)
            ->call('selectTicket', $otherTicket->id)
            ->assertNotFound();
    }

    public function test_audit_log_blocks_cross_workspace_inspection(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();
        $otherWorkspace = Workspace::where('id', '!=', $company->id)->firstOrFail();
        $otherLog = DecisionLog::where('workspace_id', $otherWorkspace->id)->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        Livewire::test(AuditLog::class)
            ->call('inspectLog', $otherLog->id)
            ->assertNotFound();
    }

    public function test_email_registration_creates_workspace_and_redirects_to_onboarding(): void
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
    }

    public function test_customer_portal_submits_and_routes_ticket_without_leaking_internal_loads(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();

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

    public function test_control_room_chaos_simulator_and_manual_override_work_for_lead(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();
        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        $ticket = Ticket::where('workspace_id', $company->id)->firstOrFail();
        $targetMember = Member::where('workspace_id', $company->id)->where('name', 'Budi')->firstOrFail();

        Livewire::test(ControlRoom::class)
            ->call('triggerChaos', 'night_storm')
            ->assertSee('22:30')
            ->call('openOverrideModal', $ticket->id)
            ->set('overrideMemberId', $targetMember->id)
            ->set('overrideReason', 'Prioritas koordinasi Lead untuk verifikasi langsung.')
            ->call('submitOverride')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('decision_logs', [
            'ticket_id' => $ticket->id,
            'override_reason' => 'Prioritas koordinasi Lead untuk verifikasi langsung.',
        ]);
    }

    public function test_focus_workspace_and_team_settings_work_safely(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

        $andi = Member::where('workspace_id', $company->id)->where('name', 'Andi')->firstOrFail();
        $ticket = Ticket::where('workspace_id', $company->id)->where('assigned_member_id', $andi->id)->firstOrFail();

        Livewire::test(FocusWorkspace::class)
            ->call('selectMember', $andi->id)
            ->set('resolutionNote', 'Perbaikan gateway selesai.')
            ->call('completeTicket', $ticket->id)
            ->assertHasNoErrors();

        $this->assertSame('resolved', $ticket->fresh()->status->value);

        Livewire::test(TeamSettings::class)
            ->set('workStart', '08:30')
            ->set('workEnd', '17:30')
            ->set('amberThreshold', 60)
            ->set('redThreshold', 80)
            ->set('cooldownMinutes', 25)
            ->call('savePolicy')
            ->assertHasNoErrors();

        $this->assertSame(80, $company->fresh()->red_threshold);
    }
}
