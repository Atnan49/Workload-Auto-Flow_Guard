<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\AuditLog;
use App\Livewire\AuthRegister;
use App\Livewire\ControlRoom;
use App\Livewire\CsDesk;
use App\Livewire\CustomerPortal;
use App\Livewire\TeamOnboarding;
use App\Livewire\TeamSettings;
use App\Models\DecisionLog;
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

    public function test_public_landing_shows_architecture_without_leaking_tenant_data(): void
    {
        $this->seed(WafGuardDemoSeeder::class);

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
            ->assertDontSee('Masuk Control Room Demo');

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
            ->assertDontSee('Akun Simulasi NusaShop');
    }

    public function test_public_lapor_without_slug_shows_slug_picker_and_with_slug_hides_other_tickets(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();

        $this->get('/lapor')
            ->assertStatus(200)
            ->assertSee('Masukkan Slug Portal Perusahaan')
            ->assertDontSee('WAF-N001');

        Livewire::test(CustomerPortal::class)
            ->set('portalSlugInput', $company->slug)
            ->call('openPortalBySlug')
            ->assertRedirect(route('portal', ['slug' => $company->slug]));

        $this->get('/lapor/'.$company->slug)
            ->assertStatus(200)
            ->assertSee('Portal Pelaporan Cerdas')
            ->assertSee('Belum Ada Tiket Dipilih')
            ->assertDontSee('Konfirmasi Tiket & Prioritas')
            ->assertDontSee('WAF-N001');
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
        $this->get('/control-room')->assertStatus(200)->assertSee('Control Room Operasional')->assertDontSee('Chaos Simulator');
        $this->get('/workspace')->assertStatus(200)->assertSee('Workspace Fokus Pribadi');
        $this->get('/cs-desk')->assertStatus(200)->assertSee('Meja Eskalasi & Triage CS');
        $this->get('/audit')->assertStatus(200)->assertSee('Audit Aliran Kerja & Digital Wellbeing');
        $this->get('/settings')->assertStatus(200)->assertSee('Ambang Batas & Kebijakan Auto-Flow');

        $this->actingAs($memberUser)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/onboarding')->assertStatus(403);
        $this->get('/cs-desk')->assertStatus(403);
        $this->get('/settings')->assertStatus(403);

        Livewire::test(ControlRoom::class)
            ->call('releaseDigestNow')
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

    public function test_team_settings_updates_workspace_policy(): void
    {
        $this->seed(WafGuardDemoSeeder::class);
        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $company = Workspace::where('slug', 'nusashop')->firstOrFail();

        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);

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
