{{--
Tampilan halaman /settings (TeamSettings) — Editorial Daylight / NightShift.
Catatan keamanan: jangan pernah mencetak JEV_API_KEY mentah ke HTML.
--}}
<div class="py-1 space-y-6">
    @if($flashMessage)
        <div
            role="status"
            class="rounded-xl px-4 py-3 text-[13px] font-medium flex items-center justify-between gap-3"
            style="background-color: var(--wg-closed-bg); color: var(--wg-closed); border: 1px solid color-mix(in srgb, var(--wg-closed) 25%, transparent);"
        >
            <span>{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="text-[12px] font-semibold underline">Tutup</button>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Sidebar Pengaturan --}}
        <aside class="wg-panel p-5 flex flex-col justify-between gap-6 lg:col-span-3 lg:sticky lg:top-20">
            <div class="space-y-4">
                <div>
                    <h1 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Pengaturan {{ $workspace->name }}
                    </h1>
                    <p class="mt-0.5 text-[12px]" style="color: var(--wg-text-secondary);">
                        Kebijakan proteksi, tim, dan integrasi
                    </p>
                </div>

                <nav aria-label="Bagian pengaturan" class="space-y-1">
                    @foreach([
                        'rules' => 'Aturan Beban & Jev AI',
                        'members' => 'Anggota & Skill Divisi',
                        'webhook' => 'Webhook & Keamanan HMAC',
                    ] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('activeSection', '{{ $key }}')"
                            @click="document.getElementById('settings-{{ $key }}')?.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                            aria-current="{{ $activeSection === $key ? 'true' : 'false' }}"
                            class="w-full text-left rounded-lg px-3.5 py-2.5 text-[13px] font-semibold"
                            style="background-color: {{ $activeSection === $key ? 'var(--wg-brand-soft)' : 'transparent' }}; color: {{ $activeSection === $key ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-primary)' }};"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </nav>
            </div>

            <div class="pt-4 border-t space-y-1" style="border-color: var(--wg-border);">
                <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                    {{ $workspace->name }}
                </div>
                <div class="text-[12px] tabular-nums" style="color: var(--wg-text-secondary);">
                    {{ $members->count() }} anggota · {{ $jevBadgeLabel }}
                </div>
            </div>
        </aside>

        {{-- Kolom Panel Pengaturan --}}
        <div class="space-y-5 lg:col-span-9">
            {{-- Panel 1: Ambang Batas & Kebijakan Auto-Flow --}}
            <section
                id="settings-rules"
                class="wg-panel p-6 space-y-5 scroll-mt-20"
                @if($activeSection === 'rules') style="border-color: var(--wg-brand);" @endif
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Ambang Batas &amp; Kebijakan Auto-Flow
                        </h2>
                        <p class="mt-0.5 text-[12px]" style="color: var(--wg-text-secondary);">
                            Atur jam kerja, ambang peringatan/putus arus Circuit Breaker, dan durasi cooldown.
                        </p>
                    </div>
                    <span
                        class="rounded-md px-2.5 py-1 text-[11px] font-semibold"
                        style="background-color: {{ $jevKeyConfigured ? 'var(--wg-closed-bg)' : 'var(--wg-brand-soft)' }}; color: {{ $jevKeyConfigured ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)' }};"
                    >
                        {{ $jevBadgeLabel }}
                    </span>
                </div>

                <form wire:submit="savePolicy" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label for="set-work-start" class="wg-label">Jam mulai kerja (WIB)</label>
                            <input id="set-work-start" type="text" wire:model="workStart" class="wg-input font-mono tabular-nums" placeholder="09:00">
                            @error('workStart') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="set-work-end" class="wg-label">Jam selesai kerja (WIB)</label>
                            <input id="set-work-end" type="text" wire:model="workEnd" class="wg-input font-mono tabular-nums" placeholder="18:00">
                            @error('workEnd') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="set-cooldown" class="wg-label">Durasi cooldown (menit)</label>
                            <input id="set-cooldown" type="number" wire:model="cooldownMinutes" class="wg-input font-mono tabular-nums">
                            @error('cooldownMinutes') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="wg-inset p-4 flex items-center justify-between gap-3">
                            <div>
                                <label for="set-amber" class="text-[13px] font-semibold block" style="color: var(--wg-text-primary);">
                                    Ambang peringatan (HALF-OPEN %)
                                </label>
                                <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                    Beban mulai dialihkan saat sesi Deep Focus
                                </div>
                            </div>
                            <input
                                id="set-amber"
                                type="number"
                                wire:model="amberThreshold"
                                class="w-20 min-h-[40px] rounded-lg px-2.5 py-1.5 font-mono text-center text-[13px] font-semibold tabular-nums"
                                style="background-color: var(--wg-amber-bg); color: var(--wg-amber); border: 1px solid color-mix(in srgb, var(--wg-amber) 30%, transparent);"
                            >
                        </div>

                        <div class="wg-inset p-4 flex items-center justify-between gap-3">
                            <div>
                                <label for="set-red" class="text-[13px] font-semibold block" style="color: var(--wg-text-primary);">
                                    Ambang putus arus (OPEN %)
                                </label>
                                <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                    Circuit Breaker menahan penugasan baru otomatis
                                </div>
                            </div>
                            <input
                                id="set-red"
                                type="number"
                                wire:model="redThreshold"
                                class="w-20 min-h-[40px] rounded-lg px-2.5 py-1.5 font-mono text-center text-[13px] font-semibold tabular-nums"
                                style="background-color: var(--wg-open-bg); color: var(--wg-open); border: 1px solid color-mix(in srgb, var(--wg-open) 30%, transparent);"
                            >
                        </div>
                    </div>
                    @error('redThreshold') <p class="text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror

                    <div class="flex justify-end pt-1">
                        <button type="submit" class="wg-btn-primary">Simpan Kebijakan Auto-Flow</button>
                    </div>
                </form>
            </section>

            {{-- Panel 2: Direktori Anggota & Skill Lintas Divisi --}}
            <section
                id="settings-members"
                class="wg-panel p-6 space-y-4 scroll-mt-20"
                @if($activeSection === 'members') style="border-color: var(--wg-brand);" @endif
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Direktori Anggota &amp; Skill Lintas Divisi ({{ $members->count() }} aktif)
                    </h2>
                    <button type="button" wire:click="openCreateMember" class="wg-btn-primary !min-h-[36px] !py-1.5 !px-3.5 !text-xs">
                        + Tambah Anggota &amp; Akun
                    </button>
                </div>

                <div class="divide-y rounded-xl border overflow-hidden" style="border-color: var(--wg-border);">
                    @foreach($members as $member)
                        <div class="p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" style="background-color: var(--wg-surface); border-color: var(--wg-border);">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                        {{ $member->name }} · {{ $member->role_title }} ({{ $member->department?->value }})
                                    </span>
                                    <x-circuit-badge :state="$member->circuit_state" />
                                    @if($member->user)
                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-medium" style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);">
                                            {{ $member->user->email }} ({{ $member->user->role?->value }})
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[12px] tabular-nums" style="color: var(--wg-text-secondary);">
                                    Skill: {{ implode(', ', $member->skills ?? []) }} · Beban {{ $member->active_load_pct }}%
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    wire:click="toggleStandby({{ $member->id }})"
                                    aria-pressed="{{ $member->is_standby ? 'true' : 'false' }}"
                                    class="min-h-[34px] rounded-lg px-2.5 py-1 text-[11px] font-semibold"
                                    style="background-color: {{ $member->is_standby ? 'var(--wg-closed-bg)' : 'var(--wg-canvas)' }}; color: {{ $member->is_standby ? 'var(--wg-closed)' : 'var(--wg-text-secondary)' }}; border: 1px solid var(--wg-border);"
                                >
                                    {{ $member->is_standby ? 'Standby ON' : 'Standby OFF' }}
                                </button>
                                <button type="button" wire:click="openEditMember({{ $member->id }})" class="wg-btn-secondary !min-h-[34px] !py-1 !px-2.5 !text-[11px]">
                                    Edit / Akun
                                </button>
                                @if($members->count() > 1)
                                    <button type="button" wire:click="deleteMember({{ $member->id }})" class="wg-btn-danger !min-h-[34px] !py-1 !px-2.5 !text-[11px]">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Panel 3: Webhook Integrasi Eksternal & HMAC-SHA256 --}}
            <section
                id="settings-webhook"
                class="wg-panel p-6 space-y-4 scroll-mt-20"
                @if($activeSection === 'webhook') style="border-color: var(--wg-brand);" @endif
                x-data="{ copiedUrl: false, copiedSecret: false, copiedJson: false, showJson: false }"
            >
                <div class="space-y-0.5">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Webhook Integrasi Eksternal &amp; HMAC-SHA256
                    </h2>
                    <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                        Kirim laporan langsung dari sistem atau website perusahaan Anda ke antrean Jev AI dengan header secret.
                    </p>
                </div>

                <div class="wg-inset px-4 py-3.5 flex flex-col gap-2.5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="font-mono text-[12px] font-semibold truncate" style="color: var(--wg-text-primary);">
                            POST {{ $webhookUrl }}
                        </span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText('{{ $webhookUrl }}'); copiedUrl = true; setTimeout(() => copiedUrl = false, 2000)"
                            class="text-[12px] font-semibold shrink-0 hover:underline"
                            style="color: var(--wg-brand-soft-text);"
                        >
                            <span x-show="!copiedUrl">Salin URL</span>
                            <span x-show="copiedUrl" x-cloak style="color: var(--wg-closed);">Tersalin</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <span class="font-mono text-[11px]" style="color: var(--wg-text-secondary);">
                            X-WafGuard-Secret: {{ $maskedSecret }}
                        </span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText('{{ $workspace->webhook_secret }}'); copiedSecret = true; setTimeout(() => copiedSecret = false, 2000)"
                            class="text-[12px] font-semibold hover:underline"
                            style="color: var(--wg-brand-soft-text);"
                        >
                            <span x-show="!copiedSecret">Salin</span>
                            <span x-show="copiedSecret" x-cloak style="color: var(--wg-closed);">Tersalin</span>
                        </button>
                        <button type="button" wire:click="rotateWebhookSecret" class="text-[12px] font-semibold hover:underline" style="color: var(--wg-amber);">
                            Putar Secret
                        </button>
                    </div>
                </div>

                <div x-show="showJson" x-collapse x-cloak class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">
                            Contoh payload JSON
                        </span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText($refs.samplePayload.innerText); copiedJson = true; setTimeout(() => copiedJson = false, 2000)"
                            class="text-[12px] font-semibold hover:underline"
                            style="color: var(--wg-brand-soft-text);"
                        >
                            <span x-show="!copiedJson">Salin JSON</span>
                            <span x-show="copiedJson" x-cloak style="color: var(--wg-closed);">Tersalin</span>
                        </button>
                    </div>
                    <pre x-ref="samplePayload" class="wg-inset p-3.5 text-xs font-mono overflow-x-auto" style="color: var(--wg-text-primary);">{
  "ticket_type": "incident",
  "title": "Checkout API 504 Gateway Timeout",
  "description": "Gagal memproses callback payment gateway.",
  "reporter_name": "Sentry Alert"
}</pre>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button type="button" @click="showJson = !showJson" class="wg-btn-secondary !min-h-[36px] !py-1.5 !px-3.5 !text-xs">
                        <span x-text="showJson ? 'Tutup Contoh JSON' : 'Lihat Contoh JSON'">Lihat Contoh JSON</span>
                    </button>
                    <button
                        type="button"
                        @click="navigator.clipboard?.writeText('{{ $webhookUrl }}'); copiedUrl = true; setTimeout(() => copiedUrl = false, 2000)"
                        class="wg-btn-primary !min-h-[36px] !py-1.5 !px-4 !text-xs"
                    >
                        <span x-show="!copiedUrl">Salin Endpoint Webhook</span>
                        <span x-show="copiedUrl" x-cloak>Endpoint Tersalin</span>
                    </button>
                </div>
            </section>
        </div>
    </div>

    {{-- Modal: Create / Edit Member & Provision User Login --}}
    @if($showMemberModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="member-modal-title"
            @keydown.escape.window="$wire.set('showMemberModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            wire:click.self="$set('showMemberModal', false)"
        >
            <div class="wg-popover w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 id="member-modal-title" class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        {{ $editingMemberId ? 'Edit Anggota & Akun Login' : 'Tambah Anggota Tim Baru' }}
                    </h3>
                    <button type="button" wire:click="$set('showMemberModal', false)" class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">
                        Tutup
                    </button>
                </div>

                <form wire:submit="saveMember" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="m-name" class="wg-label">Nama anggota</label>
                            <input id="m-name" type="text" wire:model="memberName" class="wg-input" required>
                            @error('memberName') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="m-dept" class="wg-label">Divisi</label>
                            <select id="m-dept" wire:model="memberDepartment" class="wg-input">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->value }}" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">{{ $dept->value }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="m-role-title" class="wg-label">Jabatan / peran</label>
                            <input id="m-role-title" type="text" wire:model="memberRoleTitle" placeholder="Backend Developer" class="wg-input" required>
                        </div>
                        <div>
                            <label for="m-skills" class="wg-label">Tag keahlian (pisahkan koma)</label>
                            <input id="m-skills" type="text" wire:model="memberSkills" placeholder="backend, database, api" class="wg-input" required>
                        </div>
                    </div>

                    <label for="m-standby" class="inline-flex items-center gap-2 text-[13px] font-medium" style="color: var(--wg-text-primary);">
                        <input id="m-standby" type="checkbox" wire:model="memberStandby" class="h-4 w-4 rounded accent-[#0066CC]">
                        <span>Aktifkan sebagai anggota Standby (cadangan luar jam kerja)</span>
                    </label>

                    <div class="pt-3 border-t space-y-3" style="border-color: var(--wg-border);">
                        <label for="m-provision" class="inline-flex items-center gap-2 text-[13px] font-semibold" style="color: var(--wg-brand-soft-text);">
                            <input id="m-provision" type="checkbox" wire:model.live="provisionAccount" class="h-4 w-4 rounded accent-[#0066CC]">
                            <span>Buat atau perbarui akun login untuk anggota ini</span>
                        </label>

                        @if($provisionAccount)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="sm:col-span-2">
                                    <label for="m-user-email" class="wg-label">Email login</label>
                                    <input id="m-user-email" type="email" wire:model="userEmail" placeholder="nama@perusahaan.id" class="wg-input" required>
                                    @error('userEmail') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="m-user-role" class="wg-label">Peran</label>
                                    <select id="m-user-role" wire:model="userRole" class="wg-input">
                                        <option value="member" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Member</option>
                                        <option value="cs" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">CS</option>
                                        <option value="lead" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Lead</option>
                                    </select>
                                </div>
                            </div>
                            <div x-data="{ show: false }">
                                <label for="m-user-pass" class="wg-label">
                                    Kata sandi {{ $editingMemberId ? '(kosongkan jika tidak diubah)' : '' }}
                                </label>
                                <div class="relative">
                                    <input
                                        id="m-user-pass"
                                        type="password"
                                        :type="show ? 'text' : 'password'"
                                        wire:model="userPassword"
                                        placeholder="Minimal 8 karakter"
                                        class="wg-input pr-11"
                                    >
                                    <button
                                        type="button"
                                        @click="show = !show"
                                        aria-label="Lihat kata sandi"
                                        :aria-pressed="show.toString()"
                                        :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                        class="absolute right-1 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-md hover:opacity-80"
                                        style="color: var(--wg-text-secondary);"
                                    >
                                        <svg x-show="!show" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                            <circle cx="12" cy="12" r="3" />
                                        </svg>
                                        <svg x-show="show" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a3 3 0 0 0 4.24 4.24M9.88 5.09A10.45 10.45 0 0 1 12 4.88c6 0 9.75 7.12 9.75 7.12a18.2 18.2 0 0 1-4.18 5.04M6.61 6.61A18.14 18.14 0 0 0 2.25 12s3.75 6.75 9.75 6.75a10.4 10.4 0 0 0 3.04-.45" />
                                        </svg>
                                    </button>
                                </div>
                                @error('userPassword') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showMemberModal', false)" class="wg-btn-secondary">Batal</button>
                        <button type="submit" class="wg-btn-primary">Simpan Anggota</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
