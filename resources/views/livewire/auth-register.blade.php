{{--
Tampilan halaman `/register` terpisah — fokus untuk pendaftaran Workspace baru, dengan pilihan Login di bawahnya.
--}}
<div class="mx-auto max-w-xl py-6 sm:py-10">
    <div class="wg-panel p-6 sm:p-8 space-y-5">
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
                <div class="wg-inset p-3.5">
                    <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                        KATA SANDI
                    </label>
                    <input
                        type="password"
                        wire:model="password"
                        placeholder="Minimal 8 karakter"
                        class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                        style="color: var(--wg-text-primary);"
                        required
                    >
                    @error('password') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div class="wg-inset p-3.5">
                    <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                        KONFIRMASI KATA SANDI
                    </label>
                    <input
                        type="password"
                        wire:model="passwordConfirmation"
                        placeholder="Ulangi kata sandi"
                        class="mt-1 w-full bg-transparent text-[13px] font-medium focus:outline-none"
                        style="color: var(--wg-text-primary);"
                        required
                    >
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
    </div>
</div>
