<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\TeamSettings
 * Route: /settings (RBAC: demo atau role lead).
 * Sesuai 07 - Pengaturan Tim & Webhook (/settings) di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

use App\Enums\CircuitState;
use App\Enums\Department;
use App\Enums\MemberAvailability;
use App\Enums\UserRole;
use App\Livewire\Concerns\ResolvesWorkspace;
use App\Models\Member;
use App\Models\User;
use App\Services\TelemetryCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Pengaturan Tim & Webhook - WafGuard')]
class TeamSettings extends Component
{
    use ResolvesWorkspace;

    public string $activeSection = 'rules';

    public string $workStart = '09:00';

    public string $workEnd = '18:00';

    public int $amberThreshold = 65;

    public int $redThreshold = 85;

    public int $cooldownMinutes = 30;

    public bool $showMemberModal = false;

    public ?int $editingMemberId = null;

    public string $memberName = '';

    public string $memberRoleTitle = '';

    public string $memberDepartment = 'IT';

    public string $memberSkills = '';

    public bool $memberStandby = false;

    public bool $provisionAccount = false;

    public string $userEmail = '';

    public string $userPassword = '';

    public string $userRole = 'member';

    public ?string $revealedSecret = null;

    public ?string $flashMessage = null;

    public function mount(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $this->workStart = $workspace->work_start ?: '09:00';
        $this->workEnd = $workspace->work_end ?: '18:00';
        $this->amberThreshold = (int) $workspace->amber_threshold;
        $this->redThreshold = (int) $workspace->red_threshold;
        $this->cooldownMinutes = (int) $workspace->cooldown_minutes;
    }

    public function savePolicy(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $validated = $this->validate([
            'workStart' => ['required', 'date_format:H:i'],
            'workEnd' => ['required', 'date_format:H:i'],
            'amberThreshold' => ['required', 'integer', 'min:30', 'max:90'],
            'redThreshold' => ['required', 'integer', 'min:50', 'max:100', 'gt:amberThreshold'],
            'cooldownMinutes' => ['required', 'integer', 'min:5', 'max:180'],
        ], [
            'workStart.date_format' => 'Jam mulai kerja harus berformat HH:MM (00:00 - 23:59).',
            'workEnd.date_format' => 'Jam selesai kerja harus berformat HH:MM (00:00 - 23:59).',
            'redThreshold.gt' => 'Ambang Red harus lebih besar dari ambang Amber.',
        ]);

        $workspace->update([
            'work_start' => $validated['workStart'],
            'work_end' => $validated['workEnd'],
            'amber_threshold' => $validated['amberThreshold'],
            'red_threshold' => $validated['redThreshold'],
            'cooldown_minutes' => $validated['cooldownMinutes'],
        ]);

        $this->flashMessage = 'Kebijakan Auto-Flow & ambang beban berhasil disimpan.';
    }

    public function openCreateMember(): void
    {
        if (! $this->requireAuthorizedWorkspace(UserRole::LEAD)) {
            return;
        }

        $this->resetMemberForm();
        $this->showMemberModal = true;
    }

    public function openEditMember(int $memberId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $member = Member::with('user')->where('workspace_id', $workspace->id)->findOrFail($memberId);

        $this->editingMemberId = $member->id;
        $this->memberName = $member->name;
        $this->memberRoleTitle = $member->role_title;
        $this->memberDepartment = $member->department ?: Department::OPERATIONS->value;
        $this->memberSkills = implode(', ', $member->skills ?? []);
        $this->memberStandby = (bool) $member->is_standby;
        $this->provisionAccount = false;
        $this->userEmail = $member->user?->email ?? '';
        $this->userPassword = '';
        $this->userRole = $member->user?->role?->value ?? 'member';
        $this->showMemberModal = true;
    }

    public function saveMember(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $existingMember = $this->editingMemberId
            ? Member::with('user')->where('workspace_id', $workspace->id)->findOrFail($this->editingMemberId)
            : null;

        $rules = [
            'memberName' => ['required', 'string', 'max:100'],
            'memberRoleTitle' => ['required', 'string', 'max:80'],
            'memberDepartment' => ['required', 'string', 'min:2', 'max:24'],
            'memberSkills' => ['required', 'string', 'max:250'],
            'userRole' => ['required', Rule::in(['lead', 'cs', 'member'])],
        ];

        if ($this->provisionAccount) {
            $ignoreUserId = $existingMember?->user_id;
            $rules['userEmail'] = ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($ignoreUserId)];
            $rules['userPassword'] = [$existingMember?->user_id ? 'nullable' : 'required', 'string', 'min:8'];
        }

        $validated = $this->validate($rules, [
            'memberDepartment.required' => 'Kategori / divisi anggota wajib diisi.',
            'memberDepartment.max' => 'Nama kategori maksimal 24 karakter.',
        ]);

        $normalizedDepartment = Department::normalize($validated['memberDepartment'], $workspace->departmentNames());

        $skills = collect(explode(',', $validated['memberSkills']))
            ->map(fn (string $tag) => mb_strtolower(trim($tag)))
            ->filter()
            ->values()
            ->all();

        DB::transaction(function () use ($workspace, $existingMember, $validated, $normalizedDepartment, $skills): void {
            $userId = $existingMember?->user_id;

            if ($this->provisionAccount) {
                if ($existingMember?->user) {
                    $userUpdates = [
                        'name' => $validated['memberName'],
                        'email' => $validated['userEmail'],
                        'role' => UserRole::from($validated['userRole']),
                    ];
                    if (filled($validated['userPassword'])) {
                        $userUpdates['password'] = Hash::make($validated['userPassword']);
                    }
                    $existingMember->user->update($userUpdates);
                } else {
                    $newUser = User::create([
                        'name' => $validated['memberName'],
                        'email' => $validated['userEmail'],
                        'password' => Hash::make($validated['userPassword']),
                        'role' => UserRole::from($validated['userRole']),
                    ]);
                    $userId = $newUser->id;
                }
            }

            $payload = [
                'user_id' => $userId,
                'name' => $validated['memberName'],
                'role_title' => $validated['memberRoleTitle'],
                'department' => $normalizedDepartment,
                'skills' => $skills,
                'is_standby' => $this->memberStandby,
            ];

            if ($existingMember) {
                $existingMember->update($payload);
            } else {
                Member::create(array_merge($payload, [
                    'workspace_id' => $workspace->id,
                    'active_load_pct' => 0,
                    'circuit_state' => CircuitState::CLOSED,
                ]));
            }
        });

        $this->showMemberModal = false;
        $this->flashMessage = $existingMember ? 'Data anggota berhasil diperbarui.' : 'Anggota baru berhasil ditambahkan ke workspace.';
        $this->resetMemberForm();
    }

    public function toggleStandby(int $memberId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $member = Member::where('workspace_id', $workspace->id)->findOrFail($memberId);
        $member->update(['is_standby' => ! $member->is_standby]);
        $this->flashMessage = "Status Standby {$member->name} diubah.";
    }

    public function deleteMember(int $memberId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $member = Member::where('workspace_id', $workspace->id)->findOrFail($memberId);
        if ($member->user_id !== null && ($member->user_id === Auth::id() || $member->user_id === $workspace->owner_user_id)) {
            $this->flashMessage = 'Akun pemilik workspace atau akun Anda sendiri tidak dapat dihapus.';

            return;
        }

        $name = $member->name;
        $member->delete();
        $this->flashMessage = "Anggota {$name} dihapus dari workspace.";
    }

    public function resetMemberAvailability(int $memberId): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $member = Member::where('workspace_id', $workspace->id)->findOrFail($memberId);
        $member->update([
            'availability_status' => MemberAvailability::AVAILABLE,
            'availability_note' => null,
            'availability_updated_at' => now(),
        ]);

        app(TelemetryCalculator::class)->recomputeMember($member->fresh());

        $this->flashMessage = "Status {$member->name} dikembalikan ke Siap Bekerja.";
    }

    public function revealWebhookSecret(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $this->revealedSecret = (string) $workspace->webhook_secret;
    }

    public function hideWebhookSecret(): void
    {
        $this->revealedSecret = null;
    }

    public function rotateWebhookSecret(): void
    {
        $workspace = $this->requireAuthorizedWorkspace(UserRole::LEAD);
        if (! $workspace) {
            return;
        }

        $newSecret = Str::random(64);
        $workspace->update(['webhook_secret' => $newSecret]);
        $this->revealedSecret = $newSecret;
        $this->flashMessage = 'Secret webhook baru telah dibuat. Segera salin dan perbarui integrasi Anda.';
    }

    protected function resetMemberForm(): void
    {
        $this->editingMemberId = null;
        $this->memberName = '';
        $this->memberRoleTitle = '';
        $this->memberDepartment = '';
        $this->memberSkills = '';
        $this->memberStandby = false;
        $this->provisionAccount = false;
        $this->userEmail = '';
        $this->userPassword = '';
        $this->userRole = 'member';
    }

    public function render(): View
    {
        $workspace = $this->resolveActiveWorkspace();
        $members = Member::with('user')
            ->where('workspace_id', $workspace->id)
            ->orderBy('id')
            ->get();

        $jevKeyConfigured = filled(config('services.jev.api_key'));
        $jevProvider = (string) config('services.jev.provider', 'typesafe');
        $jevBadgeLabel = match (true) {
            $jevKeyConfigured && $jevProvider === 'openrouter' => 'OpenRouter Live',
            $jevKeyConfigured => 'TypeSafe Jev Live',
            default => 'Deterministic Fallback Aktif',
        };

        $portalUrl = route('portal', ['slug' => $workspace->slug]);
        $webhookUrl = url("/api/webhooks/{$workspace->slug}/intake");
        $maskedSecret = substr((string) $workspace->webhook_secret, 0, 8).'••••••'.substr((string) $workspace->webhook_secret, -4);

        return view('livewire.team-settings', [
            'workspace' => $workspace,
            'members' => $members,
            'departments' => $workspace->departmentSuggestions(),
            'jevKeyConfigured' => $jevKeyConfigured,
            'jevBadgeLabel' => $jevBadgeLabel,
            'portalUrl' => $portalUrl,
            'webhookUrl' => $webhookUrl,
            'maskedSecret' => $maskedSecret,
        ]);
    }
}
