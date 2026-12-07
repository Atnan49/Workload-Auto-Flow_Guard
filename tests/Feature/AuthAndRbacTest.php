<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use Database\Seeders\WafGuardDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_member_cannot_access_settings_or_cs_desk_while_lead_can(): void
    {
        $this->seed(WafGuardDemoSeeder::class);

        $company = Workspace::where('slug', 'nusashop')->firstOrFail();
        $lead = User::where('email', 'lead@nusashop.test')->firstOrFail();
        $cs = User::where('email', 'cs@nusashop.test')->firstOrFail();
        $memberUser = User::where('email', 'budi@nusashop.test')->firstOrFail();

        // Guest redirected to /login
        $this->get('/control-room')->assertRedirect(route('login'));

        // Member blocked from lead/cs routes
        $this->actingAs($memberUser)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/workspace')->assertStatus(200);
        $this->get('/settings')->assertStatus(403);
        $this->get('/cs-desk')->assertStatus(403);

        // CS allowed on /cs-desk, blocked from /settings
        $this->actingAs($cs)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/cs-desk')->assertStatus(200);
        $this->get('/settings')->assertStatus(403);

        // Lead allowed everywhere
        $this->actingAs($lead)->withSession(['active_workspace_id' => $company->id]);
        $this->get('/settings')->assertStatus(200);
        $this->get('/cs-desk')->assertStatus(200);
    }

    public function test_auth_controller_register_and_login_work(): void
    {
        $this->post('/actions/register', [
            'name' => 'Alya Lead',
            'company_name' => 'Alya Studio',
            'email' => 'alya@studio.id',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect(route('onboarding'));

        $this->assertAuthenticated();
        $user = User::where('email', 'alya@studio.id')->firstOrFail();
        $this->assertSame(UserRole::LEAD, $user->role);
        $this->assertNotNull(Member::where('user_id', $user->id)->first());

        $this->post('/actions/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post('/actions/login', [
            'email' => 'alya@studio.id',
            'password' => 'secret1234',
        ])->assertRedirect(route('control-room'));
        $this->assertAuthenticatedAs($user);
    }
}
