{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/` (LandingPage) — bebas data tenant/pendaftar publik.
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
                    <a href="{{ route('portal') }}" wire:navigate class="wg-btn-secondary py-2.5 text-center">
                        Portal Pelaporan
                    </a>
                </div>
            </div>
        </div>

        {{-- Right Column: Arsitektur Sistem WafGuard 4 Tahap & 3 Ambang Sirkuit --}}
        <div id="arsitektur-jev" class="wg-panel p-5 sm:p-6 space-y-5 lg:col-span-7">
            <div class="flex items-center justify-between gap-3 border-b pb-3.5" style="border-color: var(--wg-border);">
                <div>
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Arsitektur Sistem WafGuard
                    </h2>
                    <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                        Alur proteksi kognitif dari laporan masuk hingga eksekusi terisolasi
                    </p>
                </div>
                <span
                    class="inline-flex items-center rounded-lg px-2.5 py-1 text-[11px] font-semibold shrink-0"
                    style="background-color: var(--wg-closed-bg); color: var(--wg-closed);"
                >
                    Jev Engine Live
                </span>
            </div>

            {{-- 4 Tahap Pipeline --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="wg-inset p-4 space-y-1">
                    <div class="text-[11px] font-semibold font-mono" style="color: var(--wg-brand-soft-text);">01 | INTAKE MULTI-KANAL</div>
                    <div class="text-[14px] font-semibold" style="color: var(--wg-text-primary);">Portal Publik, Meja CS &amp; Webhook</div>
                    <p class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        Menampung laporan dari pelapor eksternal, eskalasi CS, dan integrasi webhook tanpa membocorkan beban internal.
                    </p>
                </div>

                <div class="wg-inset p-4 space-y-1">
                    <div class="text-[11px] font-semibold font-mono" style="color: var(--wg-brand-soft-text);">02 | EVALUASI JEV AI</div>
                    <div class="text-[14px] font-semibold" style="color: var(--wg-text-primary);">Skor Probabilitas Terstruktur</div>
                    <p class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        Menilai urgensi blocker, pelanggaran jam pemulihan, bobot kognitif, dan kecocokan keahlian lintas divisi.
                    </p>
                </div>

                <div class="wg-inset p-4 space-y-1">
                    <div class="text-[11px] font-semibold font-mono" style="color: var(--wg-brand-soft-text);">03 | HUMAN CIRCUIT BREAKER</div>
                    <div class="text-[14px] font-semibold" style="color: var(--wg-text-primary);">Tahan, Alihkan, atau Putus Arus</div>
                    <p class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        Menahan tugas non-kritis ke Morning Digest, mengalihkan ke rekan sehat, atau memicu Cooldown saat ambang tercapai.
                    </p>
                </div>

                <div class="wg-inset p-4 space-y-1">
                    <div class="text-[11px] font-semibold font-mono" style="color: var(--wg-brand-soft-text);">04 | ROUTING &amp; JEJAK AUDIT</div>
                    <div class="text-[14px] font-semibold" style="color: var(--wg-text-primary);">Focus Workspace &amp; Transparansi</div>
                    <p class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        Setiap keputusan mencatat snapshot kondisi tim, confidence score, dan mendukung Manual Override Lead.
                    </p>
                </div>
            </div>

            {{-- 3 Ambang Sirkuit --}}
            <div class="space-y-2.5">
                <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                    3 Ambang Sirkuit Pelindung Beban
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-xl p-3.5 space-y-1" style="background-color: var(--wg-closed-bg);">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold" style="color: var(--wg-closed);">CLOSED</span>
                            <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-closed);">&lt; 65%</span>
                        </div>
                        <p class="text-[11px]" style="color: var(--wg-text-secondary);">
                            Kapasitas sehat dan siap menerima penugasan langsung.
                        </p>
                    </div>

                    <div class="rounded-xl p-3.5 space-y-1" style="background-color: var(--wg-amber-bg);">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold" style="color: var(--wg-amber);">HALF-OPEN</span>
                            <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-amber);">65–84%</span>
                        </div>
                        <p class="text-[11px]" style="color: var(--wg-text-secondary);">
                            Beban padat atau Deep Focus; tugas berat dialihkan ke rekan sehat.
                        </p>
                    </div>

                    <div class="rounded-xl p-3.5 space-y-1" style="background-color: var(--wg-open-bg);">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold" style="color: var(--wg-open);">OPEN</span>
                            <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-open);">&gt;= 85%</span>
                        </div>
                        <p class="text-[11px]" style="color: var(--wg-text-secondary);">
                            Arus tugas diputus otomatis dan masuk fase Cooldown pemulihan.
                        </p>
                    </div>
                </div>
            </div>

            <div class="wg-inset px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold">
                <span style="color: var(--wg-text-secondary);">
                    TypeSafe AI System One + Fallback Deterministik
                </span>
                <span style="color: var(--wg-closed);">SDG 3 Digital Wellbeing</span>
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
                Setiap routing dan penundaan dilengkapi skor AI serta endpoint webhook terverifikasi siap integrasi.
            </p>
        </div>
    </section>
</div>
