{{--
Tampilan halaman /control-room (ControlRoom, wire:poll.2s) — Editorial Daylight / NightShift.
--}}
<div class="space-y-6 py-1" wire:poll.2s>
    {{-- Page Header Bar --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Control Room Operasional
            </h1>
            <p class="mt-0.5 text-[13px]" style="color: var(--wg-text-secondary);">
                {{ $workspace->name }} · {{ $isWithinWorkHours ? 'Shift Siang' : 'Jam Istirahat / Malam' }} ({{ $effectiveNow->format('H:i') }} WIB) · Jam kerja {{ $workspace->work_start }} - {{ $workspace->work_end }} WIB
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($canLeadAction)
                @if($escalatedTickets->isNotEmpty())
                    <button
                        type="button"
                        wire:click="$set('showDigestDrawer', true)"
                        class="wg-btn-secondary"
                        style="border-color: var(--wg-open); color: var(--wg-open);"
                    >
                        Eskalasi Lead ({{ $escalatedTickets->count() }})
                    </button>
                @endif
                <button type="button" wire:click="$set('showDigestDrawer', true)" class="wg-btn-secondary">
                    Rilis Digest ({{ $digestTickets->count() }})
                </button>
            @endif

            <a href="{{ route('portal', ['slug' => $workspace->slug]) }}" wire:navigate class="wg-btn-primary">
                + Lapor Masalah ke Jev
            </a>
        </div>
    </div>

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

    {{-- Unified Telemetry Strip (real operational metrics only) --}}
    <section
        aria-label="Ringkasan operasional"
        class="wg-panel grid grid-cols-1 divide-y sm:grid-cols-2 sm:divide-y-0 xl:grid-cols-4 xl:divide-x overflow-hidden"
        style="border-color: var(--wg-border);"
    >
        <div class="p-4 sm:p-5 flex flex-col justify-between gap-2" style="border-color: var(--wg-border);">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">Kapasitas sehat</span>
                <span
                    class="rounded-md px-2 py-0.5 text-[11px] font-semibold"
                    style="background-color: {{ $healthyCount === $totalMembers && $unavailableCount === 0 ? 'var(--wg-closed-bg)' : 'var(--wg-amber-bg)' }}; color: {{ $healthyCount === $totalMembers && $unavailableCount === 0 ? 'var(--wg-closed)' : 'var(--wg-amber)' }};"
                >
                    {{ $healthyCount === $totalMembers && $unavailableCount === 0 ? 'Sehat' : 'Terjaga' }}
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <div class="text-2xl font-semibold tracking-tight tabular-nums" style="color: var(--wg-text-primary);">
                    {{ $healthyCount }} / {{ $totalMembers }}
                </div>
                @if($allMembers->isNotEmpty())
                    <div class="flex items-end gap-1 h-6" aria-hidden="true">
                        @foreach($allMembers->take(6) as $barMember)
                            <span
                                class="w-1.5 rounded-t"
                                style="height: {{ max(20, (int) $barMember->active_load_pct) }}%; background-color: {{ $barMember->circuit_state === \App\Enums\CircuitState::OPEN ? 'var(--wg-open)' : ($barMember->circuit_state === \App\Enums\CircuitState::HALF_OPEN ? 'var(--wg-amber)' : 'var(--wg-closed)') }};"
                            ></span>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                {{ $healthyCount }} anggota CLOSED{{ $unavailableCount > 0 ? ' · '.$unavailableCount.' tidak tersedia' : '' }}
            </div>
        </div>

        <div class="p-4 sm:p-5 flex flex-col justify-between gap-2 sm:border-l xl:border-l-0" style="border-color: var(--wg-border);">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">Tiket operasional</span>
                <span class="text-[11px] font-semibold tabular-nums" style="color: var(--wg-brand-soft-text);">
                    {{ $activeTicketsCount }} aktif
                </span>
            </div>
            <div class="text-2xl font-semibold tracking-tight tabular-nums" style="color: var(--wg-text-primary);">
                {{ $totalTickets }}
            </div>
            <div class="text-[12px] tabular-nums" style="color: var(--wg-text-secondary);">
                {{ $resolvedTicketsCount }} terselesaikan dari total tiket masuk
            </div>
        </div>

        <div class="p-4 sm:p-5 flex flex-col justify-between gap-2 sm:border-t xl:border-t-0" style="border-color: var(--wg-border);">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">Disaring Jev AI</span>
                <span class="text-[11px] font-semibold tabular-nums" style="color: var(--wg-amber);">
                    {{ $digestTickets->count() }} di Digest
                </span>
            </div>
            <div class="text-2xl font-semibold tracking-tight tabular-nums" style="color: var(--wg-text-primary);">
                {{ $filteredByJevCount }}
            </div>
            <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                Aksi THROTTLE, REROUTE, dan TRIP_CIRCUIT
            </div>
        </div>

        <div class="p-4 sm:p-5 flex flex-col justify-between gap-2 sm:border-t sm:border-l xl:border-t-0 xl:border-l-0" style="border-color: var(--wg-border);">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">Evaluasi Jev Live</span>
                <span class="font-mono text-[11px] font-medium tabular-nums" style="color: var(--wg-text-secondary);">
                    {{ $jevLiveCount }}/{{ $allLogsCount }}
                </span>
            </div>
            <div class="text-2xl font-semibold tracking-tight tabular-nums" style="color: var(--wg-text-primary);">
                {{ $jevCoveragePct !== null ? $jevCoveragePct.'%' : '0 keputusan' }}
            </div>
            <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                {{ $allLogsCount > 0 ? 'Rasio keputusan langsung TypeSafe Jev' : 'Menunggu laporan pertama masuk' }}
            </div>
        </div>
    </section>

    {{-- Main Asymmetric Split Workspace --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Kolom Kiri: Kapasitas Anggota + Ringkasan Morning Digest --}}
        <section class="space-y-4 lg:col-span-7">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Kapasitas Anggota ({{ $workspace->name }})
                </h2>
                <div class="wg-segmented" role="group" aria-label="Filter divisi anggota">
                    <button
                        type="button"
                        wire:click="$set('divisionFilter', 'all')"
                        aria-pressed="{{ $divisionFilter === 'all' ? 'true' : 'false' }}"
                        class="wg-segmented-item !px-3 !py-1 !text-[12px] {{ $divisionFilter === 'all' ? 'wg-segmented-item-active' : '' }}"
                    >
                        Semua ({{ $totalMembers }})
                    </button>
                    <button
                        type="button"
                        wire:click="$set('divisionFilter', 'tech')"
                        aria-pressed="{{ $divisionFilter === 'tech' ? 'true' : 'false' }}"
                        class="wg-segmented-item !px-3 !py-1 !text-[12px] {{ $divisionFilter === 'tech' ? 'wg-segmented-item-active' : '' }}"
                    >
                        IT &amp; Teknis
                    </button>
                    <button
                        type="button"
                        wire:click="$set('divisionFilter', 'ops')"
                        aria-pressed="{{ $divisionFilter === 'ops' ? 'true' : 'false' }}"
                        class="wg-segmented-item !px-3 !py-1 !text-[12px] {{ $divisionFilter === 'ops' ? 'wg-segmented-item-active' : '' }}"
                    >
                        Ops &amp; Finance
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @forelse($members as $member)
                    @php
                        $activeTicket = $member->assignedTickets->first();
                        $isFocus = $member->deep_focus_until && $member->deep_focus_until->isFuture();
                        $isCooldown = $member->cooldown_until && $member->cooldown_until->isFuture();
                        $availability = $member->availability_status ?? \App\Enums\MemberAvailability::AVAILABLE;
                        $isUnavailable = ! $member->isAvailable();
                        $loadPoint = number_format(($member->active_load_pct / 100) * 5, 1);
                    @endphp
                    <article class="wg-card p-4 flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-load-ring :percent="$member->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" :size="48" />
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-[15px] font-semibold truncate" style="color: var(--wg-text-primary);">{{ $member->name }}</span>
                                        @if($member->is_standby)
                                            <span class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold" style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);">Standby</span>
                                        @endif
                                        @if($isUnavailable)
                                            <span
                                                class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold"
                                                style="background-color: {{ $availability === \App\Enums\MemberAvailability::SICK ? 'var(--wg-open-bg)' : 'var(--wg-amber-bg)' }}; color: {{ $availability === \App\Enums\MemberAvailability::SICK ? 'var(--wg-open)' : 'var(--wg-amber)' }};"
                                            >
                                                {{ $availability->label() }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[12px] truncate" style="color: var(--wg-text-secondary);">
                                        {{ $member->role_title }} · {{ $member->department?->value }}
                                    </div>
                                    <div class="text-[11px] truncate" style="color: var(--wg-text-secondary);">
                                        {{ implode(', ', $member->skills ?? []) }}
                                    </div>
                                </div>
                            </div>
                            <x-circuit-badge :state="$member->circuit_state" />
                        </div>

                        <x-load-meter :percent="$member->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" size="sm" />

                        <div class="wg-inset px-3 py-2 flex items-center justify-between gap-2">
                            <span class="text-[12px] font-medium truncate" style="color: var(--wg-text-primary);">
                                @if($isUnavailable)
                                    {{ $availability->label() }}{{ $member->availability_note ? ' - '.$member->availability_note : ' - Tugas baru dialihkan' }}
                                @elseif($activeTicket)
                                    {{ $activeTicket->tracking_code }} · {{ $activeTicket->title }}
                                @else
                                    Siap menerima tugas baru
                                @endif
                            </span>
                            <div class="flex items-center gap-1.5 shrink-0">
                                @if(! $isUnavailable && $member->assignedTickets->count() > 1)
                                    <span
                                        class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold tabular-nums"
                                        style="background-color: var(--wg-amber-bg); color: var(--wg-amber);"
                                        title="{{ $member->assignedTickets->pluck('tracking_code')->implode(', ') }}"
                                    >
                                        +{{ $member->assignedTickets->count() - 1 }} lainnya
                                    </span>
                                @endif
                                <span class="font-mono text-[11px] font-semibold tabular-nums" style="color: var(--wg-text-secondary);">
                                    {{ $loadPoint }} / 5.0
                                </span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-[12px]" style="color: var(--wg-text-secondary);">
                            <span class="tabular-nums">
                                @if($isFocus)
                                    Mode Fokus · Dilindungi {{ $member->protected_count }}x
                                @elseif($isCooldown)
                                    Cooldown · Dilindungi {{ $member->protected_count }}x
                                @else
                                    Dilindungi Jev {{ $member->protected_count }}x
                                @endif
                            </span>
                            @if($activeTicket && $canLeadAction)
                                <button
                                    type="button"
                                    wire:click="openOverrideModal({{ $activeTicket->id }})"
                                    class="font-semibold hover:underline"
                                    style="color: var(--wg-brand-soft-text);"
                                >
                                    Override
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="wg-panel p-6 md:col-span-2 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="space-y-0.5">
                            <div class="text-[14px] font-semibold" style="color: var(--wg-text-primary);">
                                Tidak ada anggota di filter divisi ini
                            </div>
                            <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                                Tampilkan semua divisi untuk melihat seluruh kapasitas tim aktif.
                            </p>
                        </div>
                        <button type="button" wire:click="$set('divisionFilter', 'all')" class="wg-btn-secondary shrink-0">
                            Tampilkan Semua
                        </button>
                    </div>
                @endforelse

                {{-- Ringkasan Antrean Morning Digest --}}
                <article class="wg-card p-4 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Antrean Morning Digest ({{ $workspace->work_start }} WIB)
                        </span>
                        <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold tabular-nums" style="background-color: var(--wg-amber-bg); color: var(--wg-amber);">
                            {{ $digestTickets->count() }} tertahan
                        </span>
                    </div>

                    @if($digestTickets->first())
                        @php $firstDigest = $digestTickets->first(); @endphp
                        <div class="wg-inset p-3 space-y-0.5">
                            <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                {{ $firstDigest->tracking_code }} · {{ $firstDigest->title }}
                            </div>
                            <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                {{ $firstDigest->assignedMember ? 'Ditahan untuk '.$firstDigest->assignedMember->name : 'Menunggu jadwal rilis jam kerja' }}
                            </div>
                        </div>
                    @else
                        <div class="wg-inset p-3 text-[12px]" style="color: var(--wg-text-secondary);">
                            Belum ada tugas non-kritis yang tertahan di antrean Digest.
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-2 text-[12px] font-semibold">
                        <span style="color: var(--wg-closed);">Lindung jam istirahat aktif</span>
                        <a href="{{ route('workspace') }}" wire:navigate class="hover:underline" style="color: var(--wg-brand-soft-text);">
                            Buka Workspace
                        </a>
                    </div>
                </article>
            </div>
        </section>

        {{-- Kolom Kanan: Alur Keputusan Jev AI --}}
        <section class="space-y-4 lg:col-span-5">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <x-jev-buddy-3d :compact="true" />
                    <div>
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Alur Keputusan Jev AI
                        </h2>
                        <p class="text-[11px]" style="color: var(--wg-text-secondary);">
                            Klik Jev untuk menyapa
                        </p>
                    </div>
                </div>
                @if($canLeadAction)
                    <a href="{{ route('audit') }}" wire:navigate class="text-[12px] font-semibold hover:underline shrink-0" style="color: var(--wg-brand-soft-text);">
                        Lihat Audit Lengkap
                    </a>
                @endif
            </div>

            <div class="wg-panel divide-y overflow-hidden" style="border-color: var(--wg-border);">
                @forelse($recentLogs as $log)
                    <div class="p-4 space-y-2" style="border-color: var(--wg-border);">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-[12px] font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $log->ticket?->tracking_code ?? 'WAF' }}
                                </span>
                                <x-status-pill :status="$log->action" />
                                <span class="rounded-md px-1.5 py-0.5 font-mono text-[10px] font-semibold" style="background-color: var(--wg-subtle); color: var(--wg-text-secondary);">
                                    {{ $log->decision_source?->value ?? 'fallback' }}
                                </span>
                            </div>
                            <span class="font-mono text-[12px] font-semibold tabular-nums" style="color: var(--wg-text-primary);">
                                {{ number_format((float) $log->confidence, 3) }}
                            </span>
                        </div>

                        <div class="text-[13px] font-semibold leading-snug" style="color: var(--wg-text-primary);">
                            {{ $log->ticket?->title ?? 'Keputusan Gatekeeper' }}
                        </div>

                        <div class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            {{ $log->reason_summary }}
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1.5 text-[11px]" style="color: var(--wg-text-secondary);">
                            <span class="font-mono tabular-nums">
                                Blocker {{ number_format((float) $log->critical_blocker_prob, 2) }} ·
                                Recovery {{ number_format((float) $log->recovery_violation_prob, 2) }} ·
                                Impact {{ $log->cognitive_impact_score }}
                            </span>
                            @if($log->ticket && $canLeadAction)
                                <button
                                    type="button"
                                    wire:click="openOverrideModal({{ $log->ticket->id }})"
                                    class="font-semibold hover:underline"
                                    style="color: var(--wg-brand-soft-text);"
                                >
                                    Manual Override
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 space-y-3">
                        <div class="text-[14px] font-semibold" style="color: var(--wg-text-primary);">
                            Belum ada keputusan Jev AI tercatat
                        </div>
                        <p class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            Keputusan routing, penundaan Morning Digest, atau proteksi sirkuit akan muncul otomatis setelah laporan pertama masuk.
                        </p>
                        <a href="{{ route('portal', ['slug' => $workspace->slug]) }}" wire:navigate class="wg-btn-secondary">
                            Kirim Laporan Pertama
                        </a>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    {{-- Drawer: Morning Digest & Eskalasi Lead --}}
    @if($showDigestDrawer && $canLeadAction)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="digest-drawer-title"
            @keydown.escape.window="$wire.set('showDigestDrawer', false)"
            class="fixed inset-0 z-50 flex justify-end bg-black/50"
            wire:click.self="$set('showDigestDrawer', false)"
        >
            <div class="wg-popover h-full w-full max-w-lg rounded-none sm:rounded-l-2xl p-6 overflow-y-auto space-y-5">
                <div class="flex items-center justify-between border-b pb-4" style="border-color: var(--wg-border);">
                    <div>
                        <h3 id="digest-drawer-title" class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Antrean Morning Digest &amp; Eskalasi Lead
                        </h3>
                        <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                            Rilis tiket tertahan atau selesaikan eskalasi kritis
                        </p>
                    </div>
                    <button type="button" wire:click="$set('showDigestDrawer', false)" class="wg-btn-secondary !min-h-[36px] !py-1.5 !px-3 !text-xs">
                        Tutup
                    </button>
                </div>

                @if($canLeadAction && $digestTickets->isNotEmpty())
                    <button type="button" wire:click="releaseDigestNow" class="wg-btn-primary w-full py-2.5">
                        Rilis Semua Digest Sekarang ({{ $digestTickets->count() }} Tiket)
                    </button>
                @endif

                <div class="space-y-3">
                    <h4 class="text-[13px] font-semibold" style="color: var(--wg-open);">
                        Eskalasi Lead ({{ $escalatedTickets->count() }})
                    </h4>
                    @forelse($escalatedTickets as $esc)
                        <div class="wg-inset p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold" style="color: var(--wg-text-primary);">{{ $esc->tracking_code }}</span>
                                <x-status-pill :status="$esc->status" />
                            </div>
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">{{ $esc->title }}</div>
                            @if($canLeadAction)
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="openOverrideModal({{ $esc->id }})" class="wg-btn-primary !min-h-[34px] !py-1.5 !px-3 !text-xs">
                                        Force Assign
                                    </button>
                                    <button type="button" wire:click="selfAssignEscalated({{ $esc->id }})" class="wg-btn-secondary !min-h-[34px] !py-1.5 !px-3 !text-xs">
                                        Self-Assign
                                    </button>
                                    <button type="button" wire:click="deferToDigest({{ $esc->id }})" class="wg-btn-secondary !min-h-[34px] !py-1.5 !px-3 !text-xs">
                                        Defer to Digest
                                    </button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-[12px]" style="color: var(--wg-text-secondary);">Tidak ada tiket eskalasi kritis saat ini.</p>
                    @endforelse
                </div>

                <div class="space-y-3">
                    <h4 class="text-[13px] font-semibold" style="color: var(--wg-amber);">
                        Antrean Digest &amp; Parkir Sirkuit ({{ $digestTickets->count() }})
                    </h4>
                    @forelse($digestTickets as $dig)
                        <div class="wg-inset p-3.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold" style="color: var(--wg-text-primary);">{{ $dig->tracking_code }}</span>
                                <x-status-pill :status="$dig->status" />
                            </div>
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">{{ $dig->title }}</div>
                            <div class="text-[12px] tabular-nums" style="color: var(--wg-text-secondary);">
                                Target rilis: {{ $dig->scheduled_release_at?->copy()->setTimezone($workspace->timezone ?: 'Asia/Jakarta')->format('d M H:i') ?? $workspace->work_start }} WIB
                            </div>
                        </div>
                    @empty
                        <p class="text-[12px]" style="color: var(--wg-text-secondary);">Antrean Morning Digest sedang kosong.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Manual Override Team Lead --}}
    @if($showOverrideModal && $canLeadAction)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="override-modal-title"
            @keydown.escape.window="$wire.set('showOverrideModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            wire:click.self="$set('showOverrideModal', false)"
        >
            <div class="wg-popover w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 id="override-modal-title" class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Manual Override Team Lead
                    </h3>
                    <button type="button" wire:click="$set('showOverrideModal', false)" class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">
                        Tutup
                    </button>
                </div>

                @if($overrideTicket)
                    <div class="wg-inset p-3 space-y-1">
                        <div class="flex items-center justify-between gap-2 text-[11px] font-mono" style="color: var(--wg-text-secondary);">
                            <span class="font-semibold" style="color: var(--wg-text-primary);">{{ $overrideTicket->tracking_code }}</span>
                            <span>{{ $overrideTicket->assignedMember ? 'Saat ini: '.$overrideTicket->assignedMember->name : $overrideTicket->status->labelPelapor() }}</span>
                        </div>
                        <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            {{ $overrideTicket->title }}
                        </div>
                    </div>
                @endif

                <form wire:submit="submitOverride" class="space-y-4">
                    <div>
                        <label for="override-member" class="wg-label">Pilih anggota penerima</label>
                        <select id="override-member" wire:model="overrideMemberId" class="wg-input">
                            @foreach($allMembers as $m)
                                <option value="{{ $m->id }}" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">
                                    {{ $m->name }} ({{ $m->department?->value }} - {{ $m->active_load_pct }}% / {{ $m->circuit_state?->value }}{{ ! $m->isAvailable() ? ' · Tidak Tersedia' : '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="override-reason" class="wg-label">Alasan override (wajib untuk jejak audit)</label>
                        <textarea
                            id="override-reason"
                            wire:model="overrideReason"
                            rows="3"
                            placeholder="Jelaskan alasan kebijakan Team Lead..."
                            class="wg-input"
                            required
                        ></textarea>
                        @error('overrideReason') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" wire:click="$set('showOverrideModal', false)" class="wg-btn-secondary">Batal</button>
                        <button type="submit" class="wg-btn-primary">Terapkan Override</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
