<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\EnforceSessionTimeout;
use App\Livewire\AuditLog;
use App\Livewire\AuthLogin;
use App\Livewire\AuthRegister;
use App\Livewire\TeamOnboarding;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Database\Seeders\WafGuardTestAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RoutingAndNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_livewire_v4_hashed_passive_poll_does_not_reset_5_minute_idle_timeout(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $fourMinutesAgo = now()->subMinutes(4)->timestamp;

        $this->actingAs($lead);

        $request = Request::create('/livewire-d7f03688/update', 'POST', [
            'components' => [
                [
                    'snapshot' => '{}',
                    'updates' => [],
                    'calls' => [
                        ['path' => '', 'method' => '$refresh', 'params' => []],
                    ],
                ],
            ],
        ]);
        $session = $this->app['session']->driver();
        $session->put('auth_last_activity_at', $fourMinutesAgo);
        $request->setLaravelSession($session);

        $middleware = new EnforceSessionTimeout;
        $middleware->handle($request, fn (): Response => new Response('ok', 200));

        $this->assertSame(
            $fourMinutesAgo,
            $session->get('auth_last_activity_at'),
            'Passive Livewire v4 hashed poll must not refresh auth_last_activity_at.'
        );
    }

    public function test_unauthenticated_visit_records_intended_url_and_redirects_only_if_role_permits(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);

        // 1. Guest visits /settings -> redirected to /login with intended URL stored
        $this->get('/settings')->assertRedirect(route('login'));
        $this->assertSame(route('settings'), session('url.intended'));

        // 2. Lead logs in -> redirected to intended /settings
        Livewire::test(AuthLogin::class)
            ->set('loginEmail', 'lead@wafguard.my.id')
            ->set('loginPassword', 'WafGuard#2026')
            ->call('login')
            ->assertRedirect(route('settings'));

        $this->post('/logout')->assertRedirect(route('home'));

        // 3. Guest visits /settings, then a MEMBER logs in -> must NOT land on 403 /settings, falls back to /workspace
        $this->get('/settings')->assertRedirect(route('login'));
        Livewire::test(AuthLogin::class)
            ->set('loginEmail', 'backend@wafguard.my.id')
            ->set('loginPassword', 'WafGuard#2026')
            ->call('login')
            ->assertRedirect(route('workspace'));
    }

    public function test_post_login_url_rejects_open_redirects_and_normalizes_safe_paths(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $fallback = route('control-room');
        $host = parse_url(url('/'), PHP_URL_HOST);

        $malicious = [
            '//evil.com/workspace',
            '///evil.com/workspace',
            'https://evil.com/workspace',
            "http://evil.com\\@{$host}/workspace",
            "javascript://{$host}/lapor/%0aalert(1)",
            "data://{$host}/workspace",
            "https://evil.com@{$host}/workspace",
            "http://{$host}:9999/workspace",
            '/lapor/../admin',
            '/lapor/foo/bar',
        ];
        foreach ($malicious as $url) {
            $this->assertSame($fallback, WorkspaceContext::resolvePostLoginUrl($lead, $url), "Must reject: {$url}");
        }

        $this->assertSame(url('/settings'), WorkspaceContext::resolvePostLoginUrl($lead, '/settings/'));
        $this->assertSame(
            url('/lapor/wafguard-ops').'?kode=WAF-1234',
            WorkspaceContext::resolvePostLoginUrl($lead, '/lapor/wafguard-ops?kode=WAF-1234')
        );
    }

    public function test_role_routing_matrix_enforces_strict_boundaries_and_themed_403_recovery(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $cs = User::where('email', 'cs@wafguard.my.id')->firstOrFail();
        $member = User::where('email', 'backend@wafguard.my.id')->firstOrFail();

        // Member: only /workspace (+ public /lapor), 403 on /control-room, /audit, /cs-desk, /settings, /onboarding
        $this->actingAs($member)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/workspace')->assertStatus(200);
        $this->get('/control-room')
            ->assertStatus(403)
            ->assertSee('Kembali ke Workspace Saya')
            ->assertSee(route('workspace'), false);
        $this->get('/audit')->assertStatus(403);
        $this->get('/cs-desk')->assertStatus(403);
        $this->get('/settings')->assertStatus(403);
        $this->get('/onboarding')->assertStatus(403);

        // CS: /cs-desk, /workspace, and read-only /control-room (without Lead Digest trigger); 403 on /audit, /settings, /onboarding
        $this->actingAs($cs)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/cs-desk')->assertStatus(200);
        $this->get('/workspace')->assertStatus(200);
        $this->get('/control-room')
            ->assertStatus(200)
            ->assertSee('Control Room Operasional')
            ->assertDontSee('Rilis Digest');
        $this->get('/audit')
            ->assertStatus(403)
            ->assertSee(route('cs-desk'), false);
        $this->get('/settings')->assertStatus(403);
        $this->get('/onboarding')->assertStatus(403);

        // Lead: full access including Rilis Digest and CSV export
        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/control-room')->assertStatus(200)->assertSee('Rilis Digest');
        $this->get('/audit')->assertStatus(200);
        $this->get('/cs-desk')->assertStatus(200);
        $this->get('/settings')->assertStatus(200);
        $this->get('/onboarding')->assertStatus(200);
    }

    public function test_onboarding_finish_auto_saves_filled_form_and_dropdown_hides_onboarding_once_team_has_two_members(): void
    {
        Livewire::test(AuthRegister::class)
            ->set('name', 'Damar Lead')
            ->set('companyName', 'Damar Ops')
            ->set('email', 'damar@damarops.id')
            ->set('password', 'password123')
            ->set('passwordConfirmation', 'password123')
            ->call('register')
            ->assertRedirect(route('onboarding'));

        // Workspace has only 1 member (owner): Control Room dropdown offers "Lanjutkan Setup Tim"
        $this->get('/control-room')
            ->assertStatus(200)
            ->assertSee('Lanjutkan Setup Tim');

        // Lead fills onboarding form and clicks "Selesai & Buka Control Room" directly -> saves member AND redirects
        Livewire::test(TeamOnboarding::class)
            ->set('memberName', 'Sinta Backend')
            ->set('memberEmail', 'sinta@damarops.id')
            ->set('memberPassword', 'password123')
            ->set('department', 'IT')
            ->set('roleTitle', 'Backend Engineer')
            ->set('skillsInput', 'laravel, mysql')
            ->call('finishOnboarding')
            ->assertHasNoErrors()
            ->assertRedirect(route('control-room'));

        $this->assertDatabaseHas('users', ['email' => 'sinta@damarops.id']);

        // Workspace now has 2 members: everyday dropdown no longer nags with Onboarding
        $this->get('/control-room')
            ->assertStatus(200)
            ->assertDontSee('Onboarding Anggota')
            ->assertDontSee('Lanjutkan Setup Tim');
    }

    public function test_navigation_shell_separates_portal_surface_and_renders_role_accurate_menus(): void
    {
        $this->seed(WafGuardTestAccountsSeeder::class);
        $company = Workspace::where('slug', 'wafguard-ops')->firstOrFail();
        $lead = User::where('email', 'lead@wafguard.my.id')->firstOrFail();
        $cs = User::where('email', 'cs@wafguard.my.id')->firstOrFail();
        $member = User::where('email', 'backend@wafguard.my.id')->firstOrFail();

        // Lead on public portal gets dedicated clean Portal header with "Kembali ke Workspace", not internal nav tabs
        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/lapor/'.$company->slug)
            ->assertStatus(200)
            ->assertSee('Kembali ke Workspace')
            ->assertDontSee('aria-label="Navigasi Utama"', false);

        // Lead on internal dashboard gets Beranda Publik in account menu
        $this->get('/control-room')
            ->assertStatus(200)
            ->assertSee('Beranda Publik')
            ->assertSee('aria-label="Navigasi Utama"', false);

        // CS sees Meja CS, Workspace, Control Room, but NOT Audit or Pengaturan
        $this->actingAs($cs)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/cs-desk')
            ->assertStatus(200)
            ->assertSee('Meja CS')
            ->assertSee('Control Room')
            ->assertDontSee('>Audit<', false)
            ->assertDontSee('>Pengaturan<', false);

        // Member sees Workspace cleanly without restricted links
        $this->actingAs($member)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/workspace')
            ->assertStatus(200)
            ->assertDontSee('>Control Room<', false)
            ->assertDontSee('>Meja CS<', false)
            ->assertDontSee('>Audit<', false)
            ->assertDontSee('>Pengaturan<', false);
    }
}
