{{--
Tampilan halaman `/` mengikuti frame FigCraft `02d - Landing Minimalist (/)` — bebas data tenant publik & responsif untuk mobile.
--}}
@php
    $landingUser = auth()->user();
    $landingWorkspaceRoute = match ($landingUser?->role?->value) {
        'cs' => 'cs-desk',
        'member' => 'workspace',
        default => 'control-room',
    };
@endphp
<div class="w-full" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">
    {{-- Hero Split Section --}}
    <section class="mx-auto max-w-[1440px] px-5 py-12 sm:px-10 sm:py-16 lg:px-[120px] lg:py-[104px]">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-16">
            {{-- Hero Left Editorial --}}
            <div class="space-y-6 lg:col-span-6">
                <h1
                    class="text-[40px] sm:text-[54px] lg:text-[64px] font-semibold leading-[1.12] tracking-tight"
                    style="color: var(--wg-text-primary);"
                >
                    Workload<br>Auto-Flow
                </h1>

                <p
                    class="max-w-lg text-[15px] sm:text-base leading-[26px]"
                    style="color: var(--wg-text-secondary);"
                >
                    Pelindung kapasitas kerja tim agar insiden kritis langsung tertangani tanpa mengganggu jam fokus dan istirahat.
                </p>

                <div class="flex flex-wrap items-center gap-5 sm:gap-6 pt-2">
                    @if($landingUser)
                        <a
                            href="{{ route($landingWorkspaceRoute) }}"
                            wire:navigate
                            class="inline-flex items-center justify-center rounded-lg px-6 py-3 text-sm font-semibold text-white transition hover:opacity-95"
                            style="background-color: #0066CC;"
                        >
                            Buka Workspace
                        </a>
                    @else
                        <a
                            href="{{ route('register') }}"
                            wire:navigate
                            class="inline-flex items-center justify-center rounded-lg px-6 py-3 text-sm font-semibold text-white transition hover:opacity-95"
                            style="background-color: #0066CC;"
                        >
                            Buat Workspace
                        </a>
                    @endif
                    <a
                        href="{{ route('portal') }}"
                        wire:navigate
                        class="inline-flex items-center text-sm font-semibold transition hover:opacity-75"
                        style="color: var(--wg-text-primary);"
                    >
                        Buka Portal Lapor
                    </a>
                </div>
            </div>

            {{-- Hero Cute Blue Buddy --}}
            <div class="flex justify-center lg:col-span-6 lg:justify-end">
                <img
                    src="{{ asset('images/jev-buddy.svg') }}"
                    alt="Ilustrasi Jev AI Guardian"
                    class="h-auto w-full max-w-[320px] sm:max-w-[420px] lg:max-w-[480px] select-none"
                    width="480"
                    height="420"
                >
            </div>
        </div>
    </section>

    {{-- Rule 1 & Section Cara Kerja Asymmetric --}}
    <section
        id="cara-kerja"
        class="border-t"
        style="background-color: var(--wg-landing-alt); border-color: var(--wg-landing-rule);"
    >
        <div class="mx-auto max-w-[1440px] px-5 py-14 sm:px-10 sm:py-20 lg:px-[120px] lg:py-[96px]">
            <div class="grid grid-cols-1 items-start gap-10 lg:grid-cols-12 lg:gap-20">
                {{-- Cara Kerja Lead Column --}}
                <div class="space-y-4 lg:col-span-5">
                    <h2
                        class="text-[24px] sm:text-[28px] font-semibold leading-[36px] tracking-tight"
                        style="color: var(--wg-text-primary);"
                    >
                        Bukan sekadar antrean tiket.
                    </h2>
                    <p
                        class="text-[15px] sm:text-base leading-[26px]"
                        style="color: var(--wg-text-secondary);"
                    >
                        Aplikasi tiket biasa hanya memikirkan laporan cepat habis. WafGuard menjaga batas kognitif manusia di balik layar agar energi tim tetap utuh saat insiden nyata terjadi.
                    </p>
                </div>

                {{-- Cara Kerja Editorial Rows --}}
                <div class="lg:col-span-7 divide-y" style="border-color: var(--wg-landing-rule);">
                    <div class="pb-6 space-y-2">
                        <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Satu pintu untuk semua kanal
                        </h3>
                        <p class="text-sm leading-[22px]" style="color: var(--wg-text-secondary);">
                            Laporan dari portal pelanggan, meja CS, dan webhook sistem eksternal masuk ke alur evaluasi yang sama.
                        </p>
                    </div>

                    <div class="py-6 space-y-2" style="border-color: var(--wg-landing-rule);">
                        <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Penilaian kontekstual Jev AI
                        </h3>
                        <p class="text-sm leading-[22px]" style="color: var(--wg-text-secondary);">
                            Menilai tingkat bahaya blocker, bobot kognitif, serta batas jam istirahat, dilengkapi cadangan deterministik.
                        </p>
                    </div>

                    <div class="pt-6 space-y-2" style="border-color: var(--wg-landing-rule);">
                        <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Tahan yang rutin, teruskan yang kritis
                        </h3>
                        <p class="text-sm leading-[22px]" style="color: var(--wg-text-secondary);">
                            Gangguan pembayaran atau server mati langsung ditangani; revisi dan permintaan rutin menunggu Morning Digest.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Rule 2 & Section Integrasi Asymmetric --}}
    <section
        id="integrasi"
        class="border-t"
        style="background-color: var(--wg-surface); border-color: var(--wg-landing-rule);"
    >
        <div class="mx-auto max-w-[1440px] px-5 py-14 sm:px-10 sm:py-20 lg:px-[120px] lg:py-[96px]">
            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-20">
                {{-- Integrasi Portal Copy --}}
                <div class="space-y-4 lg:col-span-5">
                    <h2
                        class="text-[24px] sm:text-[28px] font-semibold leading-[36px] tracking-tight"
                        style="color: var(--wg-text-primary);"
                    >
                        Pakai portal kami, atau sambungkan website Anda.
                    </h2>
                    <p
                        class="text-[15px] sm:text-base leading-[26px]"
                        style="color: var(--wg-text-secondary);"
                    >
                        Cukup pasang satu tombol dari website perusahaan menuju halaman lapor WafGuard. Jika sudah punya sistem sendiri, kirim laporan dari backend lewat webhook API.
                    </p>
                    <div class="pt-2">
                        <div
                            class="inline-block max-w-full rounded-lg px-4 py-3 font-mono text-xs font-semibold break-all"
                            style="background-color: var(--wg-landing-alt); color: var(--wg-text-primary); border: 1px solid var(--wg-border);"
                        >
                            https://wafguard.my.id/lapor/slug-tim
                        </div>
                    </div>
                </div>

                {{-- Webhook API Panel --}}
                <div class="lg:col-span-7">
                    <div
                        class="rounded-xl p-6 sm:p-8 space-y-4"
                        style="background-color: #1D1D1F; border: 1px solid rgba(255, 255, 255, 0.08);"
                    >
                        <div class="text-xs font-semibold" style="color: #A1A1A6;">
                            Webhook Intake API
                        </div>

                        <div class="font-mono text-sm font-semibold break-all" style="color: #F8F9FB;">
                            POST /api/webhooks/{slug}/intake
                        </div>

                        <div class="h-px w-full" style="background-color: rgba(255, 255, 255, 0.12);"></div>

                        <pre class="overflow-x-auto font-mono text-xs leading-[22px]" style="color: #D4D4D8;">X-WafGuard-Secret: &lt;secret_workspace&gt;

{
  "title": "Checkout 504 Timeout",
  "description": "Gagal memproses callback pembayaran.",
  "ticket_type": "incident"
}</pre>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Quiet Footer --}}
    <footer
        class="border-t"
        style="background-color: var(--wg-surface); border-color: var(--wg-landing-rule);"
    >
        <div class="mx-auto flex max-w-[1440px] flex-col sm:flex-row items-center justify-between gap-4 px-5 py-7 sm:px-10 lg:px-[120px] text-xs font-medium" style="color: var(--wg-text-secondary);">
            <span>WafGuard</span>
            <div class="flex items-center gap-3">
                @if($landingUser)
                    <a href="{{ route($landingWorkspaceRoute) }}" wire:navigate class="hover:opacity-75">Workspace</a>
                    <span aria-hidden="true">|</span>
                    <a href="{{ route('portal') }}" wire:navigate class="hover:opacity-75">Portal Lapor</a>
                @else
                    <a href="{{ route('login') }}" wire:navigate class="hover:opacity-75">Masuk</a>
                    <span aria-hidden="true">|</span>
                    <a href="{{ route('register') }}" wire:navigate class="hover:opacity-75">Daftar</a>
                    <span aria-hidden="true">|</span>
                    <a href="{{ route('portal') }}" wire:navigate class="hover:opacity-75">Portal Lapor</a>
                @endif
            </div>
        </div>
    </footer>
</div>
