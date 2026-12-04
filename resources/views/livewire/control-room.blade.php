{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman utama `/control-room` (ControlRoom, wire:poll.2s) sesuai
01 - Control Room (Desktop), 01b - Mobile, & 01c - NightShift di UIUXWAFGUARD.figcraft.
--}}
<div class="space-y-5 py-1" wire:poll.2s>
    {{-- Page Header Bar --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Control Room Operasional
            </h1>
            <p class="mt-0.5 text-[13px]" style="color: var(--wg-text-secondary);">
                {{ $workspace->name }} | {{ $isWithinWorkHours ? 'Shift Siang' : 'Jam Istirahat / Malam' }} ({{ $effectiveNow->format('H:i') }} WIB) | Pembaruan otomatis setiap 2 detik
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($workspace->is_demo)
                @if(\Illuminate\Support\Facades\Route::has('demo.reset'))
                    <form method="POST" action="{{ route('demo.reset') }}">
                        @csrf
                        <button type="submit" class="wg-btn-secondary">Reset Demo</button>
                    </form>
                @else
                    <button type="button" wire:click="resetDemoState" class="wg-btn-secondary">Reset Demo</button>
                @endif
            @endif

            <button type="button" wire:click="$set('showDigestDrawer', true)" class="wg-btn-secondary">
                Rilis Digest ({{ $digestTickets->count() + $escalatedTickets->count() }})
            </button>

            <a href="{{ route('portal', ['slug' => $workspace->slug]) }}" wire:navigate class="wg-btn-primary">
                + Lapor Masalah ke Jev
            </a>
        </div>
    </div>

    @if($flashMessage)
        <div class="rounded-xl px-4 py-3 text-[13px] font-semibold flex items-center justify-between gap-3" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
            <span>{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="text-xs underline cursor-pointer">Tutup</button>
        </div>
    @endif

    {{-- Chaos Simulator & Simulated Clock Bar --}}
    <div class="wg-card px-4 py-3 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wide mr-1" style="color: var(--wg-text-secondary);">
                Simulated Clock:
            </span>
            <div class="wg-segmented !p-1">
                <button
                    type="button"
                    wire:click="setSimulatedClock(null)"
                    class="wg-segmented-item !px-2.5 !py-1 !text-[11px] cursor-pointer {{ $workspace->simulated_clock === null ? 'wg-segmented-item-active' : '' }}"
                >
                    Realtime
                </button>
                <button
                    type="button"
                    wire:click="setSimulatedClock('10:30')"
                    class="wg-segmented-item !px-2.5 !py-1 !text-[11px] cursor-pointer {{ $workspace->simulated_clock === '10:30' ? 'wg-segmented-item-active' : '' }}"
                >
                    10:30 (Kerja)
                </button>
                <button
                    type="button"
                    wire:click="setSimulatedClock('22:30')"
                    class="wg-segmented-item !px-2.5 !py-1 !text-[11px] cursor-pointer {{ $workspace->simulated_clock === '22:30' ? 'wg-segmented-item-active' : '' }}"
                >
                    22:30 (Istirahat)
                </button>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-semibold uppercase tracking-wide mr-1" style="color: var(--wg-text-secondary);">
                Chaos Simulator:
            </span>
            <button type="button" wire:click="triggerChaos('night_storm')" class="wg-btn-secondary !py-1.5 !px-3 !text-[11px]">
                Night Storm
            </button>
            <button type="button" wire:click="triggerChaos('daytime_deep_focus')" class="wg-btn-secondary !py-1.5 !px-3 !text-[11px]">
                Deep Focus
            </button>
            <button type="button" wire:click="triggerChaos('overloaded_revision')" class="wg-btn-secondary !py-1.5 !px-3 !text-[11px]">
                Overload Revisi
            </button>
            <button type="button" wire:click="triggerChaos('cross_division_vip')" class="wg-btn-secondary !py-1.5 !px-3 !text-[11px]">
                VIP Lintas Divisi
            </button>
        </div>
    </div>

    {{-- Apple Health 4-Card Summary Strip --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1 --}}
        <div class="wg-card p-4 flex flex-col justify-between gap-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold" style="color: var(--wg-text-secondary);">Status Kapasitas Tim</span>
                <span class="rounded px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
                    {{ $healthyCount === $totalMembers ? 'Sehat' : 'Terjaga' }}
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <div class="text-2xl font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    {{ $healthyCount }} / {{ $totalMembers }}
                </div>
                <div class="flex items-end gap-1 h-7">
                    @foreach($allMembers->take(5) as $barMember)
                        <span
                            class="w-2 rounded-t"
                            style="height: {{ max(20, (int) $barMember->active_load_pct) }}%; background-color: {{ $barMember->circuit_state === \App\Enums\CircuitState::OPEN ? 'var(--wg-open)' : ($barMember->circuit_state === \App\Enums\CircuitState::HALF_OPEN ? 'var(--wg-amber)' : 'var(--wg-closed)') }};"
                        ></span>
                    @endforeach
                </div>
            </div>
            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                {{ $healthyCount }} anggota berstatus CLOSED (aman menerima beban)
            </div>
        </div>

        {{-- KPI 2 --}}
        <div class="wg-card p-4 flex flex-col justify-between gap-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold" style="color: var(--wg-text-secondary);">Tiket Masuk</span>
                <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                    {{ $workspace->work_start }} - {{ $workspace->work_end }} WIB
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <div class="text-2xl font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    {{ $totalTickets }}
                </div>
                <span class="text-[11px] font-semibold" style="color: var(--wg-brand-soft-text);">
                    {{ $activeTicketsCount }} Aktif
                </span>
            </div>
            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                {{ $activeTicketsCount }} tiket aktif ditangani, {{ $resolvedTicketsCount }} terselesaikan
            </div>
        </div>

        {{-- KPI 3 --}}
        <div class="wg-card p-4 flex flex-col justify-between gap-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold" style="color: var(--wg-text-secondary);">Disaring Jev AI</span>
                <span class="rounded px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);">
                    Aktif
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <div class="text-2xl font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    {{ $filteredByJevCount }}
                </div>
                <span class="text-[11px] font-semibold" style="color: var(--wg-amber);">
                    {{ $digestTickets->count() }} Di Digest
                </span>
            </div>
            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                Proteksi THROTTLE, REROUTE, dan TRIP_CIRCUIT tercatat
            </div>
        </div>

        {{-- KPI 4 --}}
        <div class="wg-card p-4 flex flex-col justify-between gap-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-[13px] font-semibold" style="color: var(--wg-text-secondary);">Stabilitas Jev Engine</span>
                <span class="rounded px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
                    v1 Live
                </span>
            </div>
            <div class="flex items-end justify-between gap-2">
                <div class="text-2xl font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                    {{ $stabilityPct }}%
                </div>
                <span class="h-6 w-6 rounded-full border-4" style="border-color: var(--wg-closed);"></span>
            </div>
            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                SLA evaluasi AI &lt; 300 ms dengan fallback deterministik
            </div>
        </div>
    </section>

    {{-- Main Asymmetric Split Workspace --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Left Column: Kapasitas Anggota + Morning Digest Card --}}
        <div class="space-y-4 lg:col-span-7">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Kapasitas Anggota ({{ $workspace->name }})
                </h2>
                <div class="wg-segmented !p-1">
                    <button
                        type="button"
                        wire:click="$set('divisionFilter', 'all')"
                        class="wg-segmented-item !px-3 !py-1 !text-[11px] cursor-pointer {{ $divisionFilter === 'all' ? 'wg-segmented-item-active' : '' }}"
                    >
                        Semua ({{ $totalMembers }})
                    </button>
                    <button
                        type="button"
                        wire:click="$set('divisionFilter', 'tech')"
                        class="wg-segmented-item !px-3 !py-1 !text-[11px] cursor-pointer {{ $divisionFilter === 'tech' ? 'wg-segmented-item-active' : '' }}"
                    >
                        IT &amp; Teknis
                    </button>
                    <button
                        type="button"
                        wire:click="$set('divisionFilter', 'ops')"
                        class="wg-segmented-item !px-3 !py-1 !text-[11px] cursor-pointer {{ $divisionFilter === 'ops' ? 'wg-segmented-item-active' : '' }}"
                    >
                        Ops &amp; Finance
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach($members as $member)
                    @php
                        $activeTicket = $member->assignedTickets->first();
                        $isFocus = $member->deep_focus_until && $member->deep_focus_until->isFuture();
                        $isCooldown = $member->cooldown_until && $member->cooldown_until->isFuture();
                        $loadPoint = number_format(($member->active_load_pct / 100) * 5, 1);
                    @endphp
                    <div class="wg-card p-4 flex flex-col justify-between gap-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-load-ring :percent="$member->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" :size="48" />
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-base font-semibold truncate" style="color: var(--wg-text-primary);">{{ $member->name }}</span>
                                        @if($member->is_standby)
                                            <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold" style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);">Standby</span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] truncate" style="color: var(--wg-text-secondary);">
                                        {{ $member->role_title }} / {{ $member->department?->value }}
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
                                @if($activeTicket)
                                    {{ $activeTicket->tracking_code }} | {{ $activeTicket->title }}
                                @else
                                    Siap menerima tugas baru
                                @endif
                            </span>
                            <span class="font-mono text-[11px] font-semibold shrink-0" style="color: var(--wg-text-secondary);">
                                {{ $loadPoint }} / 5.0
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 text-[11px]" style="color: var(--wg-text-secondary);">
                            <span>
                                @if($isFocus)
                                    Mode Fokus Aktif | Dilindungi: {{ $member->protected_count }}
                                @elseif($isCooldown)
                                    Pemulihan Cooldown | Dilindungi: {{ $member->protected_count }}
                                @else
                                    Dilindungi Jev: {{ $member->protected_count }}x
                                @endif
                            </span>
                            @if($activeTicket && $canLeadAction)
                                <button
                                    type="button"
                                    wire:click="openOverrideModal({{ $activeTicket->id }})"
                                    class="font-semibold hover:underline cursor-pointer"
                                    style="color: var(--wg-brand-soft-text);"
                                >
                                    Override
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach

                {{-- Morning Digest Summary Card --}}
                <div class="wg-card p-4 flex flex-col justify-between gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Antrean Morning Digest {{ $workspace->work_start }} WIB
                        </span>
                        <span class="rounded px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--wg-amber-bg); color: var(--wg-amber);">
                            {{ $digestTickets->count() }} Tertahan
                        </span>
                    </div>

                    @if($digestTickets->first())
                        @php $firstDigest = $digestTickets->first(); @endphp
                        <div class="wg-inset p-3 space-y-0.5">
                            <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                {{ $firstDigest->tracking_code }} | {{ $firstDigest->title }}
                            </div>
                            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                                {{ $firstDigest->assignedMember ? 'Ditahan untuk '.$firstDigest->assignedMember->name : 'Menunggu jadwal rilis jam kerja' }}
                            </div>
                        </div>
                    @else
                        <div class="wg-inset p-3 text-[12px]" style="color: var(--wg-text-secondary);">
                            Belum ada tugas non-kritis yang ditahan di antrean Digest.
                        </div>
                    @endif

                    <div class="flex items-center justify-between gap-2 text-[11px] font-semibold">
                        <span style="color: var(--wg-closed);">Mode lindung jam kerja aktif</span>
                        <a href="{{ route('workspace') }}" wire:navigate style="color: var(--wg-brand-soft-text);">
                            Buka Workspace &gt;
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column: Alur Keputusan Jev AI --}}
        <div class="space-y-3 lg:col-span-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Alur Keputusan Jev AI
                </h2>
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold" style="color: var(--wg-closed);">
                    <span class="h-1.5 w-1.5 rounded-full" style="background-color: var(--wg-closed);"></span>
                    Live Gatekeeper
                </span>
            </div>

            <div class="wg-panel p-4 space-y-3">
                @forelse($recentLogs as $log)
                    <div class="wg-inset p-3.5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $log->ticket?->tracking_code ?? 'WAF' }}
                                </span>
                                <x-status-pill :status="$log->action" />
                                <span class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold" style="background-color: var(--wg-subtle); color: var(--wg-text-secondary);">
                                    {{ $log->decision_source?->value ?? 'fallback' }}
                                </span>
                            </div>
                            <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-primary);">
                                {{ number_format((float) $log->confidence, 3) }}
                            </span>
                        </div>

                        <div class="text-[13px] font-semibold leading-snug" style="color: var(--wg-text-primary);">
                            {{ $log->ticket?->title ?? 'Keputusan Gatekeeper' }}
                        </div>

                        <div class="text-[11px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            {{ $log->reason_summary }}
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t text-[11px]" style="border-color: var(--wg-border); color: var(--wg-text-secondary);">
                            <span class="font-mono">
                                Blocker {{ number_format((float) $log->critical_blocker_prob, 2) }} ·
                                Recovery {{ number_format((float) $log->recovery_violation_prob, 2) }} ·
                                Impact {{ $log->cognitive_impact_score }}
                            </span>
                            @if($log->ticket && $canLeadAction)
                                <button
                                    type="button"
                                    wire:click="openOverrideModal({{ $log->ticket->id }})"
                                    class="font-semibold hover:underline cursor-pointer"
                                    style="color: var(--wg-brand-soft-text);"
                                >
                                    Manual Override
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-[13px]" style="color: var(--wg-text-secondary);">
                        Belum ada keputusan Jev AI yang tercatat.
                    </div>
                @endforelse

                <div class="pt-1 flex items-center justify-between text-[11px] font-semibold">
                    <span style="color: var(--wg-text-secondary);">Semua keputusan tercatat permanen di log wellbeing</span>
                    <a href="{{ route('audit') }}" wire:navigate style="color: var(--wg-brand-soft-text);">
                        Buka Audit Wellbeing &gt;
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Drawer: Morning Digest & Escalated Lead --}}
    @if($showDigestDrawer)
        <div class="fixed inset-0 z-50 flex justify-end bg-black/50" wire:click.self="$set('showDigestDrawer', false)">
            <div class="wg-panel h-full w-full max-w-lg rounded-none sm:rounded-l-3xl p-6 overflow-y-auto space-y-5">
                <div class="flex items-center justify-between border-b pb-4" style="border-color: var(--wg-border);">
                    <div>
                        <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Antrean Morning Digest &amp; Eskalasi Lead
                        </h3>
                        <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                            Rilis tiket tertahan atau selesaikan eskalasi kritis
                        </p>
                    </div>
                    <button type="button" wire:click="$set('showDigestDrawer', false)" class="wg-btn-secondary !py-1.5 !px-3 !text-xs">
                        Tutup
                    </button>
                </div>

                @if($canLeadAction && $digestTickets->isNotEmpty())
                    <button type="button" wire:click="releaseDigestNow" class="wg-btn-primary w-full py-2.5">
                        Rilis Semua Digest Sekarang ({{ $digestTickets->count() }} Tiket)
                    </button>
                @endif

                <div class="space-y-3">
                    <h4 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--wg-open);">
                        Eskalasi Lead ({{ $escalatedTickets->count() }})
                    </h4>
                    @forelse($escalatedTickets as $esc)
                        <div class="wg-inset p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-semibold" style="color: var(--wg-text-primary);">{{ $esc->tracking_code }}</span>
                                <x-status-pill :status="$esc->status" />
                            </div>
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">{{ $esc->title }}</div>
                            @if($canLeadAction)
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" wire:click="openOverrideModal({{ $esc->id }})" class="wg-btn-primary !py-1.5 !px-3 !text-xs">
                                        Force Assign
                                    </button>
                                    <button type="button" wire:click="selfAssignEscalated({{ $esc->id }})" class="wg-btn-secondary !py-1.5 !px-3 !text-xs">
                                        Self-Assign
                                    </button>
                                    <button type="button" wire:click="deferToDigest({{ $esc->id }})" class="wg-btn-secondary !py-1.5 !px-3 !text-xs">
                                        Defer to Digest
                                    </button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs" style="color: var(--wg-text-secondary);">Tidak ada tiket eskalasi kritis.</p>
                    @endforelse
                </div>

                <div class="space-y-3">
                    <h4 class="text-xs font-semibold uppercase tracking-wide" style="color: var(--wg-amber);">
                        Antrean Digest &amp; Parkir Sirkuit ({{ $digestTickets->count() }})
                    </h4>
                    @forelse($digestTickets as $dig)
                        <div class="wg-inset p-3.5 space-y-1.5">
                            <div class="flex items-center justify-between">
                                <span class="font-mono text-xs font-semibold" style="color: var(--wg-text-primary);">{{ $dig->tracking_code }}</span>
                                <x-status-pill :status="$dig->status" />
                            </div>
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">{{ $dig->title }}</div>
                            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                                Target rilis: {{ $dig->scheduled_release_at?->format('d M H:i') ?? $workspace->work_start }} WIB
                            </div>
                        </div>
                    @empty
                        <p class="text-xs" style="color: var(--wg-text-secondary);">Antrean Morning Digest kosong.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Manual Override (Lead / Demo) --}}
    @if($showOverrideModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" wire:click.self="$set('showOverrideModal', false)">
            <div class="wg-panel w-full max-w-md p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Manual Override Team Lead
                    </h3>
                    <button type="button" wire:click="$set('showOverrideModal', false)" class="text-xs font-semibold cursor-pointer" style="color: var(--wg-text-secondary);">
                        Tutup
                    </button>
                </div>

                <form wire:submit="submitOverride" class="space-y-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">
                            Pilih Anggota Penerima
                        </label>
                        <select wire:model="overrideMemberId" class="wg-input">
                            @foreach($allMembers as $m)
                                <option value="{{ $m->id }}">
                                    {{ $m->name }} ({{ $m->department?->value }} — {{ $m->active_load_pct }}% / {{ $m->circuit_state?->value }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">
                            Alasan Override (Wajib untuk Audit)
                        </label>
                        <textarea
                            wire:model="overrideReason"
                            rows="3"
                            placeholder="Jelaskan alasan kebijakan Team Lead..."
                            class="wg-input"
                            required
                        ></textarea>
                        @error('overrideReason') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showOverrideModal', false)" class="wg-btn-secondary">Batal</button>
                        <button type="submit" class="wg-btn-primary">Terapkan Override</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
