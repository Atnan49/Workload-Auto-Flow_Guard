<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

trait HandlesWorkspaceAuth
{
    public string $name = '';

    public string $companyName = '';

    public string $email = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public string $loginEmail = '';

    public string $loginPassword = '';

    public bool $remember = false;

    public function register(): void
    {
        $rateKey = 'wafguard-register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('email', "Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$seconds} detik.");

            return;
        }
        RateLimiter::hit($rateKey, 60);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'companyName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation'],
        ], [
            'email.unique' => 'Email kerja sudah terdaftar. Silakan masuk melalui halaman Login.',
            'password.same' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $workspace = DB::transaction(function () use ($validated): Workspace {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::LEAD,
            ]);

            $baseSlug = Str::slug($validated['companyName']) ?: 'workspace';
            $slug = $baseSlug;
            $suffix = 1;
            while (Workspace::where('slug', $slug)->exists()) {
                $slug = "{$baseSlug}-{$suffix}";
                $suffix++;
            }

            $workspace = Workspace::create([
                'owner_user_id' => $user->id,
                'name' => $validated['companyName'],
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

        session()->regenerate();
        session([
            'active_workspace_id' => $workspace->id,
            'auth_last_activity_at' => now()->timestamp,
        ]);

        $this->redirectRoute('onboarding', navigate: true);
    }

    public function login(): void
    {
        $credentials = $this->validate([
            'loginEmail' => ['required', 'email'],
            'loginPassword' => ['required', 'string'],
        ]);

        $rateKey = 'wafguard-login:'.Str::lower(trim($credentials['loginEmail'])).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            $this->addError('loginEmail', "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.");

            return;
        }

        if (! Auth::attempt(['email' => $credentials['loginEmail'], 'password' => $credentials['loginPassword']], $this->remember)) {
            RateLimiter::hit($rateKey, 60);
            $this->addError('loginEmail', 'Email atau kata sandi tidak valid.');

            return;
        }

        RateLimiter::clear($rateKey);

        session()->regenerate();
        $user = Auth::user();
        $workspace = Workspace::where('owner_user_id', $user->id)->first()
            ?? Member::where('user_id', $user->id)->first()?->workspace;

        if ($workspace) {
            session(['active_workspace_id' => $workspace->id]);
        }
        session(['auth_last_activity_at' => now()->timestamp]);

        $intended = session()->pull('url.intended');
        $targetUrl = WorkspaceContext::resolvePostLoginUrl($user, is_string($intended) ? $intended : null);

        $this->redirect($targetUrl, navigate: true);
    }

    protected function redirectIfAuthenticated(): void
    {
        if (Auth::check()) {
            $this->redirectRoute($this->workspaceHomeRouteFor(Auth::user()), navigate: true);
        }
    }

    protected function workspaceHomeRouteFor(?User $user): string
    {
        return WorkspaceContext::homeRouteFor($user);
    }
}
