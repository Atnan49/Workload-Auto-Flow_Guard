{{--
Tampilan halaman `/register` terpisah — Editorial Daylight / NightShift, dengan pilihan Login di bawahnya.
--}}
<div class="mx-auto max-w-xl py-6 sm:py-10">
    <section class="wg-panel p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Buat Akun &amp; Workspace Tim
            </h1>
            <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                Daftar dengan email kerja untuk mulai mengatur alur tugas dan batas beban tim Anda.
            </p>
        </div>

        <form wire:submit="register" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="reg-name" class="wg-label">Nama lengkap</label>
                    <input
                        id="reg-name"
                        type="text"
                        wire:model="name"
                        autocomplete="name"
                        placeholder="Nama lengkap Anda"
                        class="wg-input"
                        required
                    >
                    @error('name') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="reg-company" class="wg-label">Nama perusahaan atau tim</label>
                    <input
                        id="reg-company"
                        type="text"
                        wire:model="companyName"
                        autocomplete="organization"
                        placeholder="PT Contoh Indonesia"
                        class="wg-input"
                        required
                    >
                    @error('companyName') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="reg-email" class="wg-label">Email kerja (akun Team Lead)</label>
                <input
                    id="reg-email"
                    type="email"
                    wire:model="email"
                    autocomplete="email"
                    placeholder="nama@perusahaan.com"
                    class="wg-input"
                    required
                >
                @error('email') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div x-data="{ show: false }">
                    <label for="reg-password" class="wg-label">Kata sandi</label>
                    <div class="relative">
                        <input
                            id="reg-password"
                            type="password"
                            :type="show ? 'text' : 'password'"
                            wire:model="password"
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                            class="wg-input pr-11"
                            required
                        >
                        <button
                            type="button"
                            @click="show = !show"
                            :aria-pressed="show.toString()"
                            :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
                            class="absolute right-1 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-md hover:opacity-80 cursor-pointer"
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
                    @error('password') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ show: false }">
                    <label for="reg-password-confirm" class="wg-label">Konfirmasi kata sandi</label>
                    <div class="relative">
                        <input
                            id="reg-password-confirm"
                            type="password"
                            :type="show ? 'text' : 'password'"
                            wire:model="passwordConfirmation"
                            autocomplete="new-password"
                            placeholder="Ulangi kata sandi"
                            class="wg-input pr-11"
                            required
                        >
                        <button
                            type="button"
                            @click="show = !show"
                            :aria-pressed="show.toString()"
                            :aria-label="show ? 'Sembunyikan konfirmasi kata sandi' : 'Lihat konfirmasi kata sandi'"
                            class="absolute right-1 top-1/2 -translate-y-1/2 inline-flex h-9 w-9 items-center justify-center rounded-md hover:opacity-80 cursor-pointer"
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

            <p class="text-[12px] leading-relaxed pt-1" style="color: var(--wg-text-secondary);">
                Workspace baru langsung aktif tanpa OTP dan diarahkan ke langkah onboarding untuk menambah anggota tim pertama.
            </p>

            <button type="submit" class="wg-btn-primary w-full py-2.5" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="register">Buat Workspace &amp; Tambah Anggota Tim</span>
                <span wire:loading wire:target="register">Membuat Workspace...</span>
            </button>
        </form>

        <div class="border-t pt-4 text-center text-[13px]" style="border-color: var(--wg-border); color: var(--wg-text-secondary);">
            Sudah punya akun workspace?
            <a
                href="{{ route('login') }}"
                wire:navigate
                class="ml-1 font-semibold hover:underline"
                style="color: var(--wg-brand-soft-text);"
            >
                Masuk ke Akun
            </a>
        </div>
    </section>
</div>
