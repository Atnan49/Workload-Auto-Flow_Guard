{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/onboarding` sesuai 02c - Onboarding Tim di UIUXWAFGUARD.figcraft.
--}}
<div class="py-2 space-y-6">
    @if($flashMessage)
        <div class="rounded-xl px-4 py-3 text-[13px] font-semibold flex items-center justify-between" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
            <span>{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="text-xs underline cursor-pointer">Tutup</button>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Left Card: Form Tambah Anggota Tim --}}
        <div class="wg-panel p-6 sm:p-8 space-y-5 lg:col-span-7">
            <div>
                <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    Tambahkan Anggota Tim Pertama Anda
                </h1>
                <p class="mt-1 text-[13px]" style="color: var(--wg-text-secondary);">
                    Setiap anggota otomatis dibuatkan akun email login ke Focus Workspace serta profil keahlian untuk routing Jev AI
                </p>
            </div>

            <form wire:submit="addMember" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            NAMA LENGKAP ANGGOTA
                        </label>
                        <input
                            type="text"
                            wire:model="memberName"
                            placeholder="Nama lengkap anggota"
                            class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('memberName') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            EMAIL LOGIN ANGGOTA
                        </label>
                        <input
                            type="email"
                            wire:model="memberEmail"
                            placeholder="nama@perusahaan.com"
                            class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('memberEmail') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            DIVISI / UNIT KERJA
                        </label>
                        <select
                            wire:model="department"
                            class="mt-1 w-full bg-transparent text-[13px] font-semibold focus:outline-none"
                            style="color: var(--wg-text-primary);"
                        >
                            @foreach($departments as $dept)
                                <option value="{{ $dept->value }}" style="color: #1D1D1F;">{{ $dept->value }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            PERAN / JABATAN
                        </label>
                        <input
                            type="text"
                            wire:model="roleTitle"
                            placeholder="Backend Developer"
                            class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('roleTitle') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            PERAN AKSES LOGIN
                        </label>
                        <select
                            wire:model="accountRole"
                            class="mt-1 w-full bg-transparent text-[13px] font-semibold focus:outline-none"
                            style="color: var(--wg-text-primary);"
                        >
                            <option value="member" style="color: #1D1D1F;">Anggota Tim (Focus Workspace)</option>
                            <option value="cs" style="color: #1D1D1F;">Customer Service (Meja CS)</option>
                            <option value="lead" style="color: #1D1D1F;">Team Lead (Kontrol Penuh)</option>
                        </select>
                    </div>

                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            KATA SANDI AWAL ANGGOTA
                        </label>
                        <input
                            type="password"
                            wire:model="memberPassword"
                            placeholder="Minimal 8 karakter"
                            class="mt-1 w-full bg-transparent font-mono text-[13px] font-medium focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('memberPassword') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="wg-inset p-3.5" style="border-color: color-mix(in srgb, var(--wg-brand) 40%, var(--wg-border));">
                    <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-brand-soft-text);">
                        KEAHLIAN / TAG PENUGASAN OTOMATIS (JEV AI)
                    </label>
                    <input
                        type="text"
                        wire:model="skillsInput"
                        placeholder="backend, database, api, checkout"
                        class="mt-1 w-full bg-transparent text-[13px] font-semibold focus:outline-none"
                        style="color: var(--wg-text-primary);"
                        required
                    >
                    @error('skillsInput') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div class="wg-inset p-4 flex items-center justify-between gap-4">
                    <div>
                        <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Jadikan Siaga Cadangan (Standby Luar Jam Kerja)
                        </div>
                        <div class="mt-0.5 text-[11px]" style="color: var(--wg-text-secondary);">
                            Shift standar workspace {{ $workspace->work_start }} - {{ $workspace->work_end }} WIB | Matikan jika khusus jam kerja normal
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="$toggle('isStandby')"
                        class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors cursor-pointer"
                        style="background-color: {{ $isStandby ? 'var(--wg-closed)' : 'var(--wg-subtle)' }};"
                        aria-pressed="{{ $isStandby ? 'true' : 'false' }}"
                    >
                        <span
                            class="inline-block h-5 w-5 rounded-full bg-white transition-transform"
                            style="transform: translateX({{ $isStandby ? '24px' : '4px' }});"
                        ></span>
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 pt-1">
                    <button type="submit" class="wg-btn-secondary flex-1 py-3">
                        + Tambahkan Anggota ke Tim
                    </button>
                    <button type="button" wire:click="finishOnboarding" class="wg-btn-primary flex-1 py-3">
                        Simpan Tim &amp; Buka Control Room &gt;
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Column: Checklist Anggota & Portal Link --}}
        <div class="space-y-5 lg:col-span-5">
            <div class="wg-panel p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Anggota Terdaftar di Workspace Ini
                    </h2>
                    <span class="text-[11px] font-semibold" style="color: {{ $members->count() >= 2 ? 'var(--wg-closed)' : 'var(--wg-amber)' }};">
                        {{ $members->count() }} Aktif {{ $members->count() < 2 ? '| Tambah >= 1 lagi' : '| Siap Routing' }}
                    </span>
                </div>

                <div class="space-y-2.5">
                    @foreach($members as $member)
                        <div
                            class="rounded-xl p-3.5 flex items-center justify-between gap-3"
                            style="background-color: {{ $member->user_id === auth()->id() ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; border: 1px solid var(--wg-border);"
                        >
                            <div class="min-w-0">
                                <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                    {{ $member->name }}
                                    @if($member->user_id === auth()->id())
                                        <span class="text-[11px] font-normal">(Anda)</span>
                                    @endif
                                </div>
                                <div class="text-[11px] truncate" style="color: var(--wg-text-secondary);">
                                    {{ $member->department?->value }} | {{ implode(', ', $member->skills ?? []) }}
                                    @if($member->user)
                                        | {{ $member->user->email }}
                                    @endif
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded px-2.5 py-1 text-[11px] font-semibold"
                                style="background-color: var(--wg-surface); color: {{ $member->is_standby ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)' }};"
                            >
                                {{ $member->user_id === auth()->id() ? 'Owner Aktif' : ($member->is_standby ? 'Standby' : 'Aktif') }}
                            </span>
                        </div>
                    @endforeach
                </div>

                @if($members->count() < 2)
                    <div class="wg-inset p-3.5 text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        Belum ada dummy data di workspace ini. Tambahkan minimal 1 staf teknis/operasional agar Jev AI dan Circuit Breaker langsung aktif membagi beban kerja.
                    </div>
                @endif
            </div>

            <div class="wg-panel p-6 space-y-3" x-data="{ copied: false }">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Tautan Portal Pelaporan Perusahaan
                    </h2>
                    <span class="text-[11px] font-semibold" style="color: var(--wg-closed);">Otomatis Dibuat</span>
                </div>

                <div class="wg-inset px-4 py-3 flex items-center justify-between gap-3">
                    <span class="font-mono text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                        {{ $portalUrl }}
                    </span>
                    <button
                        type="button"
                        @click="navigator.clipboard?.writeText('{{ $portalUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="text-[11px] font-semibold shrink-0 cursor-pointer"
                        style="color: var(--wg-brand-soft-text);"
                    >
                        <span x-show="!copied">Salin Link</span>
                        <span x-show="copied" x-cloak style="color: var(--wg-closed);">Tersalin!</span>
                    </button>
                </div>

                <p class="text-[11px]" style="color: var(--wg-text-secondary);">
                    Bagikan ke pelanggan atau divisi internal setelah daftar anggota tim siap.
                </p>
            </div>
        </div>
    </div>
</div>
