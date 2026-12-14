<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'company_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $workspace = DB::transaction(function () use ($validated): Workspace {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::LEAD,
            ]);

            $baseSlug = Str::slug($validated['company_name']) ?: 'workspace';
            $slug = $baseSlug;
            $suffix = 1;
            while (Workspace::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $workspace = Workspace::create([
                'owner_user_id' => $user->id,
                'name' => $validated['company_name'],
                'slug' => $slug,
                'is_demo' => false,
                'demo_template' => false,
                'work_start' => '09:00',
                'work_end' => '18:00',
                'timezone' => 'Asia/Jakarta',
                'amber_threshold' => 65,
                'red_threshold' => 85,
                'cooldown_minutes' => 30,
                'webhook_secret' => Str::random(64),
            ]);

            Member::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'role_title' => 'Team Lead',
                'department' => Department::OPERATIONS,
                'skills' => ['management', 'coordination', 'triage'],
                'is_standby' => false,
                'active_load_pct' => 0,
                'circuit_state' => CircuitState::CLOSED,
            ]);

            Auth::login($user);

            return $workspace;
        });

        $request->session()->regenerate();
        $request->session()->put('active_workspace_id', $workspace->id);
        $request->session()->put('auth_last_activity_at', now()->timestamp);

        return redirect()->route('onboarding');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak valid.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();
        $user = Auth::user();

        $workspace = Workspace::where('owner_user_id', $user->id)->first()
            ?? Member::where('user_id', $user->id)->first()?->workspace;

        if ($workspace !== null) {
            $request->session()->put('active_workspace_id', $workspace->id);
        }
        $request->session()->put('auth_last_activity_at', now()->timestamp);

        $intended = $request->session()->pull('url.intended');
        $targetUrl = WorkspaceContext::resolvePostLoginUrl($user, is_string($intended) ? $intended : null);

        return redirect()->to($targetUrl);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
