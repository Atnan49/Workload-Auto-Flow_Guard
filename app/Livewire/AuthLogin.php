<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\AuthLogin
 * Sesuai 02b - Daftar & Masuk (/register & /login) di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Masuk ke Workspace — WafGuard')]
class AuthLogin extends Component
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
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'companyName' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation'],
        ], [
            'email.unique' => 'Email kerja sudah terdaftar. Silakan masuk di panel kanan.',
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
        session(['active_workspace_id' => $workspace->id]);

        $this->redirectRoute('onboarding', navigate: true);
    }

    public function login(): void
    {
        $credentials = $this->validate([
            'loginEmail' => ['required', 'email'],
            'loginPassword' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => $credentials['loginEmail'], 'password' => $credentials['loginPassword']], $this->remember)) {
            $this->addError('loginEmail', 'Email atau kata sandi tidak valid.');

            return;
        }

        session()->regenerate();
        $user = Auth::user();
        $workspace = Workspace::where('owner_user_id', $user->id)->first()
            ?? Member::where('user_id', $user->id)->first()?->workspace
            ?? Workspace::where('slug', 'nusashop')->first();

        if ($workspace) {
            session(['active_workspace_id' => $workspace->id]);
        }

        $targetRoute = match ($user->role) {
            UserRole::CS => 'cs-desk',
            UserRole::MEMBER => 'workspace',
            default => 'control-room',
        };

        $this->redirectRoute($targetRoute, navigate: true);
    }

    public function fillDemoCredentials(string $email): void
    {
        $this->loginEmail = $email;
        $this->loginPassword = 'password';
    }

    public function enterDemoSandbox(): void
    {
        Auth::logout();
        $demo = Workspace::where('is_demo', true)->first() ?? Workspace::first();
        if ($demo) {
            session(['active_workspace_id' => $demo->id]);
        }

        $this->redirectRoute('control-room', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.auth-login', [
            'primaryMode' => 'login',
        ]);
    }
}
