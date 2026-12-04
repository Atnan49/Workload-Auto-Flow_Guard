{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/settings` (TeamSettings) sesuai 07 - Pengaturan Tim & Webhook di UIUXWAFGUARD.figcraft.
Catatan keamanan: jangan pernah mencetak JEV_API_KEY mentah ke HTML.
--}}
<div class="py-1 space-y-5">
    @if($flashMessage)
        <div class="rounded-xl px-4 py-3 text-[13px] font-semibold flex items-center justify-between gap-3" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
            <span>{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="text-xs underline cursor-pointer">Tutup</button>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Left Settings Sidebar --}}
        <aside class="wg-panel p-5 flex flex-col justify-between gap-6 lg:col-span-3">
            <div class="space-y-4">
                <h1 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Pengaturan {{ $workspace->name }}
                </h1>

                <nav class="space-y-1.5">
                    @foreach([
                        'rules' => 'Aturan Beban & Jev AI',
                        'members' => 'Anggota & Skill Divisi',
                        'webhook' => 'Webhook & Keamanan HMAC',
                    ] as $key => $label)
                        <button
                            type="button"
                            wire:click="$set('activeSection', '{{ $key }}')"
                            class="w-full text-left rounded-xl px-3.5 py-2.5 text-[13px] font-semibold transition cursor-pointer"
                            style="background-color: {{ $activeSection === $key ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; color: {{ $activeSection === $key ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-primary)' }};"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </nav>
            </div>

            <div class="wg-inset p-3.5 space-y-1">
                <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                    {{ $workspace->name }} Workspace
                </div>
                <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                    {{ $members->count() }} Anggota | {{ $jevBadgeLabel }}
                </div>
            </div>
        </aside>

        {{-- Right Panels Column --}}
        <div class="space-y-5 lg:col-span-9">
            {{-- Panel 1: Ambang Batas & Kebijakan Auto-Flow --}}
            @if($activeSection === 'rules' || $activeSection === 'all')
                <div class="wg-panel p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                                Ambang Batas &amp; Kebijakan Auto-Flow
                            </h2>
                            <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                                Konfigurasi jam kerja, ambang Amber/Red Circuit Breaker, dan durasi pemulihan
                            </p>
                        </div>
                        <span
                            class="rounded px-2.5 py-1 text-[11px] font-semibold"
                            style="background-color: {{ $jevKeyConfigured ? 'var(--wg-closed-bg)' : 'var(--wg-brand-soft)' }}; color: {{ $jevKeyConfigured ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)' }};"
                        >
                            {{ $jevBadgeLabel }}
                        </span>
                    </div>

                    <form wire:submit="savePolicy" class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <div class="wg-inset p-3.5">
                                <label class="block text-[11px] font-semibold" style="color: var(--wg-text-secondary);">JAM MULAI KERJA</label>
                                <input type="text" wire:model="workStart" class="mt-1 w-full bg-transparent font-mono text-[13px] font-semibold focus:outline-none" style="color: var(--wg-text-primary);" placeholder="09:00">
                                @error('workStart') <p class="mt-1 text-[11px]" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                            </div>

                            <div class="wg-inset p-3.5">
                                <label class="block text-[11px] font-semibold" style="color: var(--wg-text-secondary);">JAM SELESAI KERJA</label>
                                <input type="text" wire:model="workEnd" class="mt-1 w-full bg-transparent font-mono text-[13px] font-semibold focus:outline-none" style="color: var(--wg-text-primary);" placeholder="18:00">
                                @error('workEnd') <p class="mt-1 text-[11px]" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                            </div>

                            <div class="wg-inset p-3.5">
                                <label class="block text-[11px] font-semibold" style="color: var(--wg-text-secondary);">DURASI COOLDOWN (MENIT)</label>
                                <input type="number" wire:model="cooldownMinutes" class="mt-1 w-full bg-transparent font-mono text-[13px] font-semibold focus:outline-none" style="color: var(--wg-text-primary);">
                                @error('cooldownMinutes') <p class="mt-1 text-[11px]" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="wg-inset p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">Ambang Peringatan (HALF-OPEN / Amber %)</div>
                                    <div class="text-[11px]" style="color: var(--wg-text-secondary);">Beban mulai dialihkan saat Deep Focus</div>
                                </div>
                                <input type="number" wire:model="amberThreshold" class="w-20 rounded-lg px-2.5 py-1.5 font-mono text-center text-[13px] font-semibold" style="background-color: var(--wg-amber-bg); color: var(--wg-amber);">
                            </div>

                            <div class="wg-inset p-3.5 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">Ambang Putus Arus (OPEN / Red %)</div>
                                    <div class="text-[11px]" style="color: var(--wg-text-secondary);">Circuit Breaker memutus tugas otomatis</div>
                                </div>
                                <input type="number" wire:model="redThreshold" class="w-20 rounded-lg px-2.5 py-1.5 font-mono text-center text-[13px] font-semibold" style="background-color: var(--wg-open-bg); color: var(--wg-open);">
                            </div>
                        </div>
                        @error('redThreshold') <p class="text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror

                        <div class="flex justify-end pt-1">
                            <button type="submit" class="wg-btn-primary">Simpan Kebijakan Auto-Flow</button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Panel 2: Direktori Anggota & Skill Lintas Divisi --}}
            <div class="wg-panel p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Direktori Anggota &amp; Skill Lintas Divisi ({{ $members->count() }} Aktif)
                    </h2>
                    <button type="button" wire:click="openCreateMember" class="wg-btn-primary !py-2 !px-3.5 !text-xs">
                        + Tambah Anggota &amp; Akun
                    </button>
                </div>

                <div class="space-y-2.5">
                    @foreach($members as $member)
                        <div class="wg-inset p-3.5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                        {{ $member->name }} | {{ $member->role_title }} / {{ $member->department?->value }}
                                    </span>
                                    <x-circuit-badge :state="$member->circuit_state" />
                                    @if($member->user)
                                        <span class="rounded px-2 py-0.5 text-[10px] font-semibold" style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);">
                                            {{ $member->user->email }} ({{ $member->user->role?->value }})
                                        </span>
                                    @endif
                                </div>
                                <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                                    Skills: {{ implode(', ', $member->skills ?? []) }} · Beban {{ $member->active_load_pct }}%
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    wire:click="toggleStandby({{ $member->id }})"
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold cursor-pointer"
                                    style="background-color: {{ $member->is_standby ? 'var(--wg-closed-bg)' : 'var(--wg-surface)' }}; color: {{ $member->is_standby ? 'var(--wg-closed)' : 'var(--wg-text-secondary)' }}; border: 1px solid var(--wg-border);"
                                >
                                    {{ $member->is_standby ? 'Standby ON' : 'Standby OFF' }}
                                </button>
                                <button type="button" wire:click="openEditMember({{ $member->id }})" class="wg-btn-secondary !py-1 !px-2.5 !text-[11px]">
                                    Edit / Akun
                                </button>
                                @if($members->count() > 1)
                                    <button type="button" wire:click="deleteMember({{ $member->id }})" class="wg-btn-danger !py-1 !px-2.5 !text-[11px]">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Panel 3: Webhook Integrasi Eksternal & HMAC (sesuai FigCraft 07) --}}
            <div class="wg-panel p-6 space-y-4" x-data="{ copiedUrl: false, copiedSecret: false, copiedJson: false, showJson: false }">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Webhook Integrasi Eksternal &amp; HMAC-SHA256
                    </h2>
                    <span class="rounded px-2.5 py-1 text-[11px] font-semibold" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
                        Verifikasi Aktif
                    </span>
                </div>

                <div class="wg-inset px-4 py-3.5 flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="font-mono text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                            POST {{ $webhookUrl }}
                        </span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText('{{ $webhookUrl }}'); copiedUrl = true; setTimeout(() => copiedUrl = false, 2000)"
                            class="text-[11px] font-semibold cursor-pointer shrink-0"
                            style="color: var(--wg-brand-soft-text);"
                        >
                            <span x-show="!copiedUrl">Salin URL</span>
                            <span x-show="copiedUrl" x-cloak style="color: var(--wg-closed);">Tersalin!</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <span class="font-mono text-[11px]" style="color: var(--wg-text-secondary);">
                            X-WafGuard-Secret: {{ $maskedSecret }}
                        </span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText('{{ $workspace->webhook_secret }}'); copiedSecret = true; setTimeout(() => copiedSecret = false, 2000)"
                            class="text-[11px] font-semibold cursor-pointer"
                            style="color: var(--wg-brand-soft-text);"
                        >
                            <span x-show="!copiedSecret">Salin</span>
                            <span x-show="copiedSecret" x-cloak style="color: var(--wg-closed);">Tersalin!</span>
                        </button>
                        <button type="button" wire:click="rotateWebhookSecret" class="text-[11px] font-semibold cursor-pointer" style="color: var(--wg-amber);">
                            Putar
                        </button>
                    </div>
                </div>

                <div x-show="showJson" x-collapse x-cloak class="space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--wg-text-secondary);">
                            Contoh Payload JSON
                        </span>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText($refs.samplePayload.innerText); copiedJson = true; setTimeout(() => copiedJson = false, 2000)"
                            class="text-[11px] font-semibold cursor-pointer"
                            style="color: var(--wg-brand-soft-text);"
                        >
                            <span x-show="!copiedJson">Salin JSON</span>
                            <span x-show="copiedJson" x-cloak style="color: var(--wg-closed);">Tersalin!</span>
                        </button>
                    </div>
                    <pre x-ref="samplePayload" class="wg-inset p-3.5 text-xs font-mono overflow-x-auto" style="color: var(--wg-text-primary);">{
  "ticket_type": "incident",
  "title": "Checkout API 504 Gateway Timeout",
  "description": "Gagal memproses callback payment gateway.",
  "reporter_name": "Sentry Alert"
}</pre>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-[11px]" style="color: var(--wg-text-secondary);">
                        Integrasi langsung laporan eksternal ke antrean Jev AI dengan proteksi header secret
                    </span>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="showJson = !showJson" class="wg-btn-secondary !py-2 !px-3.5 !text-xs">
                            <span x-text="showJson ? 'Tutup JSON' : 'Contoh JSON'">Contoh JSON</span>
                        </button>
                        <button
                            type="button"
                            @click="navigator.clipboard?.writeText('{{ $webhookUrl }}'); copiedUrl = true; setTimeout(() => copiedUrl = false, 2000)"
                            class="wg-btn-primary !py-2 !px-4 !text-xs"
                        >
                            <span x-show="!copiedUrl">Salin Endpoint Webhook</span>
                            <span x-show="copiedUrl" x-cloak>Endpoint Tersalin!</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Create / Edit Member & Provision User Login --}}
    @if($showMemberModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" wire:click.self="$set('showMemberModal', false)">
            <div class="wg-panel w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        {{ $editingMemberId ? 'Edit Anggota & Akun Login' : 'Tambah Anggota Tim Baru' }}
                    </h3>
                    <button type="button" wire:click="$set('showMemberModal', false)" class="text-xs font-semibold cursor-pointer" style="color: var(--wg-text-secondary);">
                        Tutup
                    </button>
                </div>

                <form wire:submit="saveMember" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Nama Anggota</label>
                            <input type="text" wire:model="memberName" class="wg-input" required>
                            @error('memberName') <p class="mt-1 text-[11px]" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Divisi</label>
                            <select wire:model="memberDepartment" class="wg-input">
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->value }}">{{ $dept->value }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Jabatan / Peran</label>
                            <input type="text" wire:model="memberRoleTitle" placeholder="Backend Developer" class="wg-input" required>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Skill Tags (pisahkan koma)</label>
                            <input type="text" wire:model="memberSkills" placeholder="backend, database, api" class="wg-input" required>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-[13px] font-semibold cursor-pointer" style="color: var(--wg-text-primary);">
                        <input type="checkbox" wire:model="memberStandby" class="rounded text-[#0066CC]">
                        <span>Aktifkan sebagai anggota Standby (cadangan luar jam kerja)</span>
                    </label>

                    <div class="pt-2 border-t space-y-3" style="border-color: var(--wg-border);">
                        <label class="inline-flex items-center gap-2 text-[13px] font-semibold cursor-pointer" style="color: var(--wg-brand-soft-text);">
                            <input type="checkbox" wire:model.live="provisionAccount" class="rounded text-[#0066CC]">
                            <span>Buat / perbarui akun login User untuk anggota ini</span>
                        </label>

                        @if($provisionAccount)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Email Login</label>
                                    <input type="email" wire:model="userEmail" placeholder="nama@perusahaan.id" class="wg-input" required>
                                    @error('userEmail') <p class="mt-1 text-[11px]" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Peran</label>
                                    <select wire:model="userRole" class="wg-input">
                                        <option value="member">Member</option>
                                        <option value="cs">CS</option>
                                        <option value="lead">Lead</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">
                                    Kata Sandi {{ $editingMemberId ? '(kosongkan jika tidak diubah)' : '' }}
                                </label>
                                <input type="password" wire:model="userPassword" placeholder="Minimal 8 karakter" class="wg-input">
                                @error('userPassword') <p class="mt-1 text-[11px]" style="color: var(--wg-open);">{{ $message }}</p> @enderror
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
