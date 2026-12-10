{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/register` & `/login` sesuai 02b - Daftar & Masuk di UIUXWAFGUARD.figcraft.
--}}
<div class="py-4">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Left Card: Buat Akun & Workspace Tim (/register) --}}
        <div class="wg-panel p-6 sm:p-8 space-y-5 lg:col-span-7 {{ ($primaryMode ?? 'login') === 'register' ? 'ring-2 ring-[#0066CC]/30' : '' }}">
            <div>
                <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    Buat Akun &amp; Workspace Tim
                </h1>
                <p class="mt-1 text-[13px]" style="color: var(--wg-text-secondary);">
                    Daftar dengan email kerja untuk mulai membentuk alur kerja sehat tim Anda
                </p>
            </div>

            <form wire:submit="register" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            NAMA LENGKAP
                        </label>
                        <input
                            type="text"
                            wire:model="name"
                            placeholder="Nama lengkap Anda"
                            class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('name') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            NAMA PERUSAHAAN / TIM
                        </label>
                        <input
                            type="text"
                            wire:model="companyName"
                            placeholder="PT Contoh Indonesia"
                            class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('companyName') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="wg-inset p-3.5" style="border-color: color-mix(in srgb, var(--wg-brand) 40%, var(--wg-border));">
                    <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-brand-soft-text);">
                        EMAIL KERJA (AKUN TEAM LEAD)
                    </label>
                    <input
                        type="email"
                        wire:model="email"
                        placeholder="nama@perusahaan.com"
                        class="mt-1 w-full bg-transparent text-[13px] font-semibold focus:outline-none"
                        style="color: var(--wg-text-primary);"
                        required
                    >
                    @error('email') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="wg-inset p-3.5" x-data="{ show: false }">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            KATA SANDI
                        </label>
                        <div class="mt-1 flex items-center gap-2">
                            <input
                                :type="show ? 'text' : 'password'"
                                wire:model="password"
                                placeholder="Minimal 8 karakter"
                                class="w-full bg-transparent text-[13px] font-medium focus:outline-none"
                                style="color: var(--wg-text-primary);"
                                required
                            >
                            <button
                                type="button"
                                @click="show = !show"
                                :aria-pressed="show.toString()"
                                :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                                class="shrink-0 rounded-md p-1 transition hover:opacity-80 cursor-pointer"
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
                        @error('password') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div class="wg-inset p-3.5" x-data="{ show: false }">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            KONFIRMASI KATA SANDI
                        </label>
                        <div class="mt-1 flex items-center gap-2">
                            <input
                                :type="show ? 'text' : 'password'"
                                wire:model="passwordConfirmation"
                                placeholder="Ulangi kata sandi"
                                class="w-full bg-transparent text-[13px] font-medium focus:outline-none"
                                style="color: var(--wg-text-primary);"
                                required
                            >
                            <button
                                type="button"
                                @click="show = !show"
                                :aria-pressed="show.toString()"
                                :aria-label="show ? 'Sembunyikan konfirmasi kata sandi' : 'Lihat konfirmasi kata sandi'"
                                class="shrink-0 rounded-md p-1 transition hover:opacity-80 cursor-pointer"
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
                    </div>
                </div>

                <div class="wg-inset p-3.5 text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                    Workspace baru otomatis aktif tanpa kode OTP dan langsung masuk ke langkah onboarding untuk menambah anggota tim pertama.
                </div>

                <button type="submit" class="wg-btn-primary w-full py-3" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="register">Buat Workspace &amp; Tambah Anggota Tim &gt;</span>
                    <span wire:loading wire:target="register">Membuat Workspace...</span>
                </button>
            </form>
        </div>

        {{-- Right Card: Masuk ke Akun Terdaftar (/login) --}}
        <div class="wg-panel p-6 sm:p-8 space-y-5 lg:col-span-5 {{ ($primaryMode ?? 'login') === 'login' ? 'ring-2 ring-[#0066CC]/30' : '' }}">
            <div>
                <h2 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    Masuk ke Akun Terdaftar
                </h2>
                <p class="mt-1 text-[13px]" style="color: var(--wg-text-secondary);">
                    Untuk Team Lead, CS, dan Anggota yang akun emailnya sudah ditambahkan oleh Lead
                </p>
            </div>

            <form wire:submit="login" class="space-y-3.5">
                <div class="wg-inset p-3.5">
                    <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                        EMAIL TERDAFTAR
                    </label>
                    <input
                        type="email"
                        wire:model="loginEmail"
                        placeholder="nama@perusahaan.com"
                        class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                        style="color: var(--wg-text-primary);"
                        required
                    >
                    @error('loginEmail') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div class="wg-inset p-3.5" x-data="{ show: false }">
                    <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                        KATA SANDI
                    </label>
                    <div class="mt-1 flex items-center gap-2">
                        <input
                            :type="show ? 'text' : 'password'"
                            wire:model="loginPassword"
                            placeholder="••••••••••••"
                            class="w-full bg-transparent text-[13px] font-medium focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        <button
                            type="button"
                            @click="show = !show"
                            :aria-pressed="show.toString()"
                            :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                            class="shrink-0 rounded-md p-1 transition hover:opacity-80 cursor-pointer"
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
                    @error('loginPassword') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between text-[11px]">
                    <label class="inline-flex items-center gap-2 cursor-pointer" style="color: var(--wg-text-secondary);">
                        <input type="checkbox" wire:model="remember" class="rounded border-gray-300 text-[#0066CC]">
                        <span>Tetap masuk di perangkat ini</span>
                    </label>
                    <span class="font-semibold" style="color: var(--wg-brand-soft-text);">Rute otomatis per peran</span>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-xl py-3 text-[13px] font-semibold transition hover:opacity-90 cursor-pointer"
                    style="background-color: var(--wg-text-primary); color: var(--wg-surface); box-shadow: var(--wg-shadow-pill);"
                >
                    <span wire:loading.remove wire:target="login">Masuk ke Workspace (/login)</span>
                    <span wire:loading wire:target="login">Memeriksa Akun...</span>
                </button>
            </form>

            <div class="rounded-xl p-3.5 space-y-1" style="background-color: var(--wg-brand-soft);">
                <div class="text-[11px] font-semibold tracking-wide" style="color: var(--wg-brand-soft-text);">
                    PEMETAAN HALAMAN SETELAH MASUK
                </div>
                <div class="text-[13px] font-medium" style="color: var(--wg-text-primary);">
                    Lead -&gt; Control Room | CS -&gt; Meja Triage | Anggota -&gt; Workspace Fokus Pribadi
                </div>
            </div>
        </div>
    </div>
</div>
