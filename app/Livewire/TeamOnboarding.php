<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\TeamOnboarding
 * Sesuai 02c - Onboarding Tim (/onboarding) di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\UserRole;
use App\Livewire\Concerns\ResolvesWorkspace;
use App\Models\Member;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Onboarding Anggota Tim - WafGuard')]
class TeamOnboarding extends Component
{
    use ResolvesWorkspace;

    public string $memberName = '';

    public string $memberEmail = '';

    public string $memberPassword = '';

    public string $department = 'IT';

    public string $roleTitle = '';

    public string $skillsInput = '';

    public string $accountRole = 'member';

    public bool $isStandby = false;

    public ?string $flashMessage = null;

    public function mount(): void
    {
        $this->requireAuthorizedWorkspace(UserRole::LEAD);
    }

    public function addMember(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $validated = $this->validate([
            'memberName' => ['required', 'string', 'max:100'],
            'memberEmail' => ['required', 'email', 'max:150', 'unique:users,email'],
            'memberPassword' => ['required', 'string', 'min:8'],
            'department' => ['required', 'string', 'min:2', 'max:24'],
            'roleTitle' => ['required', 'string', 'max:80'],
            'skillsInput' => ['required', 'string', 'max:250'],
            'accountRole' => ['required', Rule::in(['lead', 'cs', 'member'])],
        ], [
            'memberEmail.unique' => 'Email anggota ini sudah digunakan.',
            'department.required' => 'Kategori / divisi anggota wajib diisi.',
            'department.max' => 'Nama kategori maksimal 24 karakter.',
        ]);

        $normalizedDepartment = Department::normalize($validated['department'], $workspace->departmentNames());

        $skills = collect(explode(',', $validated['skillsInput']))
            ->map(fn (string $tag) => mb_strtolower(trim($tag)))
            ->filter()
            ->values()
            ->all();

        DB::transaction(function () use ($workspace, $validated, $normalizedDepartment, $skills): void {
            $user = User::create([
                'name' => $validated['memberName'],
                'email' => $validated['memberEmail'],
                'password' => Hash::make($validated['memberPassword']),
                'role' => UserRole::from($validated['accountRole']),
            ]);

            Member::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'name' => $validated['memberName'],
                'role_title' => $validated['roleTitle'],
                'department' => $normalizedDepartment,
                'skills' => $skills,
                'is_standby' => $this->isStandby,
                'active_load_pct' => 0,
                'circuit_state' => CircuitState::CLOSED,
            ]);
        });

        $this->flashMessage = "Anggota {$validated['memberName']} ({$normalizedDepartment}) dan akun login ({$validated['memberEmail']}) berhasil ditambahkan.";
        $this->reset(['memberName', 'memberEmail', 'memberPassword', 'roleTitle', 'skillsInput', 'isStandby']);
    }

    public function finishOnboarding(): void
    {
        if (! $this->requireAuthorizedWorkspace(UserRole::LEAD)) {
            return;
        }

        $hasPendingInput = trim($this->memberName) !== ''
            || trim($this->memberEmail) !== ''
            || trim($this->memberPassword) !== ''
            || trim($this->roleTitle) !== ''
            || trim($this->skillsInput) !== '';

        if ($hasPendingInput) {
            $this->addMember();
        }

        $this->redirectRoute('control-room', navigate: true);
    }

    public function render(): View
    {
        $workspace = $this->resolveActiveWorkspace();
        $members = Member::with('user')
            ->where('workspace_id', $workspace->id)
            ->orderBy('id')
            ->get();

        return view('livewire.team-onboarding', [
            'workspace' => $workspace,
            'members' => $members,
            'departments' => $workspace->departmentSuggestions(),
            'portalUrl' => route('portal', ['slug' => $workspace->slug]),
        ]);
    }
}
