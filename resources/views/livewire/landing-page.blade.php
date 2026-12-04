{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/` (LandingPage) sesuai 02 - Landing & Entry di UIUXWAFGUARD.figcraft.
--}}
<div class="space-y-8 py-4">
    {{-- Hero Split Showcase --}}
    <section id="cara-kerja" class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
        {{-- Left Column --}}
        <div class="space-y-6 lg:col-span-5">
            <div class="space-y-4">
                <span
                    class="inline-flex items-center rounded-lg px-3 py-1 text-[11px] font-semibold tracking-tight"
                    style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);"
                >
                    Techcomfest 2027 | Digital Wellbeing
                </span>

                <h1 class="text-3xl sm:text-[34px] font-semibold leading-tight tracking-tight" style="color: var(--wg-text-primary);">
                    Lindungi Fokus Tim Tanpa Melewatkan Insiden Kritis
                </h1>

                <p class="text-[15px] sm:text-base leading-relaxed" style="color: var(--wg-text-secondary);">
                    WafGuard memadukan AI Gatekeeper Jev dan pelindung kapasitas real-time agar laporan operasional tidak menumpuk di satu anggota.
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ route('register') }}" wire:navigate class="wg-btn-primary px-5 py-3">
                        Buat Workspace Tim (Email)
                    </a>
                    <a href="{{ route('login') }}" wire:navigate class="wg-btn-secondary px-5 py-3">
                        Masuk ke Akun &gt;
                    </a>
                </div>
            </div>

            {{-- Quick Launch / Onboarding Card --}}
            <div id="alur-3-langkah" class="wg-panel p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                        Mulai Workspace Baru dalam Hitungan Menit
                    </h2>
                    <span class="text-[11px] font-semibold" style="color: var(--wg-brand-soft-text);">
                        Alur Kerja Nyata
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <a
                        href="{{ route('register') }}"
                        wire:navigate
                        class="rounded-xl p-3 transition block"
                        style="background-color: var(--wg-brand-soft); border: 1px solid color-mix(in srgb, var(--wg-brand) 25%, transparent);"
                    >
                        <div class="text-[12px] font-semibold" style="color: var(--wg-text-primary);">1. Daftar Email</div>
                        <div class="mt-0.5 text-[11px]" style="color: var(--wg-text-secondary);">Buat workspace tim</div>
                        <div class="mt-1 text-[10px] font-semibold" style="color: var(--wg-brand-soft-text);">Aktif instan tanpa OTP</div>
                    </a>

                    <div class="wg-inset p-3">
                        <div class="text-[12px] font-semibold" style="color: var(--wg-text-primary);">2. Tambah Anggota</div>
                        <div class="mt-0.5 text-[11px]" style="color: var(--wg-text-secondary);">Atur divisi &amp; skill</div>
                        <div class="mt-1 text-[10px]" style="color: var(--wg-text-secondary);">Onboarding tim pertama</div>
                    </div>

                    <div class="wg-inset p-3">
                        <div class="text-[12px] font-semibold" style="color: var(--wg-text-primary);">3. Bagikan /lapor</div>
                        <div class="mt-0.5 text-[11px]" style="color: var(--wg-text-secondary);">Portal &amp; Webhook HMAC</div>
                        <div class="mt-1 text-[10px]" style="color: var(--wg-text-secondary);">Jev &amp; Guard aktif 24/7</div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5">
                    <a href="{{ route('register') }}" wire:navigate class="wg-btn-primary flex-1 py-2.5 text-center">
                        Daftar Sekarang dengan Email Kerja
                    </a>

                    @if(\Illuminate\Support\Facades\Route::has('demo.enter'))
                        <form method="POST" action="{{ route('demo.enter') }}" class="sm:w-auto">
                            @csrf
                            <button type="submit" class="wg-btn-secondary w-full py-2.5">
                                Masuk Control Room Demo
                            </button>
                        </form>
                    @else
                        <button type="button" wire:click="enterDemoWorkspace" class="wg-btn-secondary py-2.5">
                            Masuk Control Room Demo
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column: Live Showcase Preview Window --}}
        <div id="arsitektur-jev" class="wg-panel p-5 sm:p-6 space-y-5 lg:col-span-7">
            {{-- Mac-style Window Bar --}}
            <div class="flex items-center justify-between gap-3 border-b pb-3.5" style="border-color: var(--wg-border);">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--wg-subtle);"></span>
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--wg-subtle);"></span>
                    <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--wg-subtle);"></span>
                    <span class="ml-1.5 font-mono text-[11px] truncate" style="color: var(--wg-text-secondary);">
                        wafguard.local/dashboard | {{ $showcaseWorkspace?->name ?? 'NusaShop' }} Live
                    </span>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-semibold shrink-0"
                    style="background-color: var(--wg-closed-bg); color: var(--wg-closed);"
                >
                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: var(--wg-closed);"></span>
                    Jev Engine Live
                </span>
            </div>

            {{-- Capacity Rings Row --}}
            <div class="space-y-3">
                <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Pantauan Beban {{ $showcaseWorkspace?->name ?? 'NusaShop' }} Saat Ini
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    @forelse($members as $member)
                        <div class="wg-inset p-3 flex flex-col items-center text-center gap-2">
                            <x-load-ring :percent="$member->active_load_pct" :amber="$showcaseWorkspace->amber_threshold ?? 65" :red="$showcaseWorkspace->red_threshold ?? 85" :size="48" />
                            <div>
                                <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">{{ $member->name }}</div>
                                <div class="text-[11px]" style="color: var(--wg-text-secondary);">{{ $member->department?->value ?? 'IT' }}</div>
                            </div>
                        </div>
                    @empty
                        @foreach([['Andi', 'IT Backend', 82], ['Citra', 'Frontend', 58], ['Budi', 'Standby IT', 20], ['Eko', 'Finance Ops', 28]] as [$name, $role, $pct])
                            <div class="wg-inset p-3 flex flex-col items-center text-center gap-2">
                                <x-load-ring :percent="$pct" :size="48" />
                                <div>
                                    <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">{{ $name }}</div>
                                    <div class="text-[11px]" style="color: var(--wg-text-secondary);">{{ $role }}</div>
                                </div>
                            </div>
                        @endforeach
                    @endforelse
                </div>
            </div>

            {{-- Jev Filtering Branches --}}
            <div class="space-y-3">
                <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Bagaimana Jev Menyaring Laporan Masuk
                </h3>
                <div class="space-y-2.5">
                    @forelse($recentDecisions as $idx => $log)
                        @php
                            $isProtected = in_array($log->action?->value, ['THROTTLE', 'REROUTE', 'TRIP_CIRCUIT'], true);
                            $boxBg = $isProtected ? 'var(--wg-closed-bg)' : 'var(--wg-brand-soft)';
                            $boxFg = $isProtected ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)';
                        @endphp
                        <div class="rounded-xl p-3.5 space-y-1" style="background-color: {{ $boxBg }};">
                            <div class="text-[11px] font-semibold font-mono" style="color: {{ $boxFg }};">
                                {{ $log->ticket?->tracking_code ?? 'WAF-001' }} | {{ $log->action?->value ?? 'ALLOW' }} | Confidence {{ number_format((float) $log->confidence, 3) }}
                            </div>
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                {{ $log->ticket?->title ?? 'Laporan Operasional' }} -&gt; {{ $log->targetMember?->name ?? 'Antrean Aman' }}
                            </div>
                            <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                {{ $log->reason_summary }}
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl p-3.5 space-y-1" style="background-color: var(--wg-brand-soft);">
                            <div class="text-[11px] font-semibold font-mono" style="color: var(--wg-brand-soft-text);">
                                WAF-D001 | ROUTE LANGSUNG | Confidence 0.940
                            </div>
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                Checkout gagal memproses pembayaran -&gt; Andi (IT Backend)
                            </div>
                            <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                Kategori INCIDENT kritis langsung menembus ke developer tepat waktu.
                            </div>
                        </div>
                        <div class="rounded-xl p-3.5 space-y-1" style="background-color: var(--wg-closed-bg);">
                            <div class="text-[11px] font-semibold font-mono" style="color: var(--wg-closed);">
                                WAF-D004 | MORNING DIGEST 09:00 | Confidence 0.910
                            </div>
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                Revisi laporan transaksi bulanan -&gt; Ditahan untuk Eko (Finance)
                            </div>
                            <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                Tugas non-kritis ditunda agar fokus jam kerja siang tetap utuh.
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Footer Strip --}}
            <div class="wg-inset px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold">
                <span style="color: var(--wg-text-secondary);">
                    SLA Respon AI: 180 ms | {{ $memberCount }} Anggota {{ $showcaseWorkspace?->name ?? 'NusaShop' }} Aktif
                </span>
                <span style="color: var(--wg-closed);">0 Overload Hari Ini</span>
            </div>
        </div>
    </section>

    {{-- Bottom 3 Pillar Cards --}}
    <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="wg-card p-5 space-y-2">
            <div class="text-[11px] font-semibold tracking-wide" style="color: var(--wg-brand-soft-text);">01 | GATEKEEPER AI</div>
            <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">Perlindungan Fokus Otomatis</h3>
            <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                Jev menahan laporan rutin dan mencegah kelelahan digital sebelum ambang terlampaui.
            </p>
        </div>

        <div class="wg-card p-5 space-y-2">
            <div class="text-[11px] font-semibold tracking-wide" style="color: var(--wg-brand-soft-text);">02 | UNIFIED TEAM</div>
            <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">Satu Alur Lintas Divisi</h3>
            <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                IT, Creative, CS, Operations, dan Finance berkoordinasi tanpa pesan terpecah.
            </p>
        </div>

        <div class="wg-card p-5 space-y-2">
            <div class="text-[11px] font-semibold tracking-wide" style="color: var(--wg-brand-soft-text);">03 | AUDIT &amp; WEBHOOK</div>
            <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">Jejak Keputusan Transparan</h3>
            <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                Setiap routing dan penundaan dilengkapi skor AI serta endpoint webhook HMAC siap integrasi.
            </p>
        </div>
    </section>
</div>
