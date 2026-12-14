{{--
Tampilan halaman /onboarding (TeamOnboarding) — Editorial Daylight / NightShift.
--}}
<div class="py-2 space-y-6">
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
        {{-- Kolom Kiri: Form Tambah Anggota Tim --}}
        <section class="wg-panel p-6 sm:p-8 space-y-6 lg:col-span-7">
            <div class="space-y-1">
                <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    Tambahkan Anggota Tim Pertama Anda
                </h1>
                <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                    Setiap anggota langsung mendapat akun login dan profil keahlian untuk routing otomatis Jev AI.
                </p>
            </div>

            <form wire:submit="addMember" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="onb-name" class="wg-label">Nama lengkap anggota</label>
                        <input
                            id="onb-name"
                            type="text"
                            wire:model="memberName"
                            placeholder="Nama lengkap anggota"
                            class="wg-input"
                            required
                        >
                        @error('memberName') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="onb-email" class="wg-label">Email login anggota</label>
                        <input
                            id="onb-email"
                            type="email"
                            wire:model="memberEmail"
                            placeholder="nama@perusahaan.com"
                            class="wg-input"
                            required
                        >
                        @error('memberEmail') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="onb-dept" class="wg-label">Kategori / divisi karyawan</label>
                        <input
                            id="onb-dept"
                            type="text"
                            list="onb-dept-list"
                            wire:model="department"
                            maxlength="24"
                            placeholder="Contoh: Operasional, Farmasi, Gudang, IT"
                            class="wg-input"
                            required
                        >
                        <datalist id="onb-dept-list">
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}"></option>
                            @endforeach
                        </datalist>
                        @if(count($departments) > 0)
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @foreach(array_slice($departments, 0, 6) as $dept)
                                    <button
                                        type="button"
                                        wire:click="$set('department', @js($dept))"
                                        class="rounded-md px-2 py-0.5 text-[11px] font-medium"
                                        style="background-color: {{ strcasecmp($department, $dept) === 0 ? 'var(--wg-brand-soft)' : 'var(--wg-subtle)' }}; color: {{ strcasecmp($department, $dept) === 0 ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-secondary)' }};"
                                    >
                                        {{ $dept }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        @error('department') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="onb-role-title" class="wg-label">Peran / jabatan</label>
                        <input
                            id="onb-role-title"
                            type="text"
                            wire:model="roleTitle"
                            placeholder="Contoh: Apoteker, Staff Gudang, Backend Developer"
                            class="wg-input"
                            required
                        >
                        @error('roleTitle') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="onb-account-role" class="wg-label">Peran akses login</label>
                        <select id="onb-account-role" wire:model="accountRole" class="wg-input">
                            <option value="member" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Anggota Tim (Focus Workspace)</option>
                            <option value="cs" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Customer Service (Meja CS)</option>
                            <option value="lead" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Team Lead (Kontrol Penuh)</option>
                        </select>
                    </div>

                    <div>
                        <label for="onb-password" class="wg-label">Kata sandi awal anggota</label>
                        <div class="relative">
                            <input
                                id="onb-password"
                                type="password"
                                wire:model="memberPassword"
                                placeholder="Minimal 8 karakter"
                                class="wg-input font-mono pr-11"
                                required
                            >
                            <button
                                type="button"
                                data-pw-toggle
                                data-pw-target="onb-password"
                                data-pw-shown="false"
                                aria-pressed="false"
                                aria-label="Lihat kata sandi"
                                class="absolute right-1 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-md hover:opacity-80 cursor-pointer"
                                style="color: var(--wg-text-secondary);"
                            >
                                <svg data-pw-icon="show" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg data-pw-icon="hide" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a3 3 0 0 0 4.24 4.24M9.88 5.09A10.45 10.45 0 0 1 12 4.88c6 0 9.75 7.12 9.75 7.12a18.2 18.2 0 0 1-4.18 5.04M6.61 6.61A18.14 18.14 0 0 0 2.25 12s3.75 6.75 9.75 6.75a10.4 10.4 0 0 0 3.04-.45" />
                                </svg>
                            </button>
                        </div>
                        @error('memberPassword') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label for="onb-skills" class="wg-label">Keahlian / kata kunci tugas (pisahkan dengan koma)</label>
                    <input
                        id="onb-skills"
                        type="text"
                        wire:model="skillsInput"
                        placeholder="Contoh: resep, stok obat, pengiriman, kasir, backend, api"
                        class="wg-input"
                        required
                    >
                    @error('skillsInput') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div class="wg-inset p-4 flex items-center justify-between gap-4">
                    <div>
                        <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Siaga cadangan di luar jam kerja (Standby)
                        </div>
                        <div class="mt-0.5 text-[12px]" style="color: var(--wg-text-secondary);">
                            Jam kerja standar {{ $workspace->work_start }} - {{ $workspace->work_end }} WIB. Matikan jika hanya bertugas pada shift normal.
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="$toggle('isStandby')"
                        class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full"
                        style="background-color: {{ $isStandby ? 'var(--wg-closed)' : 'var(--wg-subtle)' }};"
                        aria-pressed="{{ $isStandby ? 'true' : 'false' }}"
                        aria-label="Aktifkan siaga cadangan luar jam kerja"
                    >
                        <span
                            class="inline-block h-5 w-5 rounded-full bg-white transition-transform"
                            style="transform: translateX({{ $isStandby ? '24px' : '4px' }});"
                        ></span>
                    </button>
                </div>

                <div class="space-y-2 pt-1">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <button type="submit" class="wg-btn-secondary flex-1 py-2.5" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="addMember">+ Simpan &amp; Tambah Lagi</span>
                            <span wire:loading wire:target="addMember">Menyimpan...</span>
                        </button>
                        <button type="button" wire:click="finishOnboarding" class="wg-btn-primary flex-1 py-2.5" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="finishOnboarding">Selesai &amp; Buka Control Room</span>
                            <span wire:loading wire:target="finishOnboarding">Menyimpan &amp; Membuka...</span>
                        </button>
                    </div>
                    <p class="text-[11px]" style="color: var(--wg-text-secondary);">
                        Jika formulir sedang terisi, data anggota di atas otomatis ikut disimpan saat Anda menekan Selesai &amp; Buka Control Room.
                    </p>
                </div>
            </form>
        </section>

        {{-- Kolom Kanan: Daftar Anggota & Tautan Portal --}}
        <div class="space-y-5 lg:col-span-5">
            <section class="wg-panel p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Anggota Terdaftar
                    </h2>
                    <span class="text-[12px] font-semibold tabular-nums" style="color: {{ $members->count() >= 2 ? 'var(--wg-closed)' : 'var(--wg-amber)' }};">
                        {{ $members->count() }} aktif {{ $members->count() < 2 ? '(tambah min. 1 lagi)' : '(siap routing)' }}
                    </span>
                </div>

                <div class="divide-y rounded-lg border overflow-hidden" style="border-color: var(--wg-border);">
                    @foreach($members as $member)
                        <div
                            class="p-3.5 flex items-center justify-between gap-3"
                            style="background-color: {{ $member->user_id === auth()->id() ? 'var(--wg-brand-soft)' : 'var(--wg-surface)' }}; border-color: var(--wg-border);"
                        >
                            <div class="min-w-0">
                                <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                    {{ $member->name }}
                                    @if($member->user_id === auth()->id())
                                        <span class="text-[12px] font-normal" style="color: var(--wg-text-secondary);">(Anda)</span>
                                    @endif
                                </div>
                                <div class="text-[12px] truncate" style="color: var(--wg-text-secondary);">
                                    {{ $member->department }} · {{ implode(', ', $member->skills ?? []) }}
                                    @if($member->user)
                                        · {{ $member->user->email }}
                                    @endif
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                style="background-color: var(--wg-canvas); color: {{ $member->is_standby ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)' }}; border: 1px solid var(--wg-border);"
                            >
                                {{ $member->user_id === auth()->id() ? 'Owner' : ($member->is_standby ? 'Standby' : 'Aktif') }}
                            </span>
                        </div>
                    @endforeach
                </div>

                @if($members->count() < 2)
                    <p class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        Tambahkan minimal satu anggota teknis atau operasional agar Jev AI dan Circuit Breaker dapat membagi beban kerja secara otomatis.
                    </p>
                @endif
            </section>

            <section class="wg-panel p-6 space-y-3" x-data="{ copied: false }">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Tautan Portal Pelaporan
                    </h2>
                    <span class="text-[11px] font-semibold" style="color: var(--wg-closed);">Siap dibagikan</span>
                </div>

                <div class="wg-inset px-3.5 py-2.5 flex items-center justify-between gap-3">
                    <span class="font-mono text-[12px] font-medium truncate" style="color: var(--wg-text-primary);">
                        {{ $portalUrl }}
                    </span>
                    <button
                        type="button"
                        @click="navigator.clipboard?.writeText('{{ $portalUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="text-[12px] font-semibold shrink-0 px-2 py-1 rounded-md hover:opacity-80"
                        style="color: var(--wg-brand-soft-text);"
                    >
                        <span x-show="!copied">Salin link</span>
                        <span x-show="copied" x-cloak style="color: var(--wg-closed);">Tersalin</span>
                    </button>
                </div>

                <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                    Bagikan tautan ini ke pelanggan atau divisi internal setelah daftar anggota tim selesai diatur.
                </p>
            </section>
        </div>
    </div>
</div>
