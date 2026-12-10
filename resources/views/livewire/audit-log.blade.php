{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/audit` (AuditLog) sesuai 06 - Audit & Wellbeing di UIUXWAFGUARD.figcraft.
--}}
<div class="space-y-5 py-1">
    {{-- Page Header Bar --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Audit Aliran Kerja &amp; Digital Wellbeing
            </h1>
            <p class="mt-0.5 text-[13px]" style="color: var(--wg-text-secondary);">
                Laporan transparansi keputusan Jev AI dan indeks beban sehat tim {{ $workspace->name }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="wg-segmented !p-1">
                @foreach(['today' => 'Hari Ini', '7d' => '7 Hari', '30d' => '30 Hari', 'all' => 'Semua'] as $key => $label)
                    <button
                        type="button"
                        wire:click="$set('period', '{{ $key }}')"
                        class="wg-segmented-item !px-3 !py-1 !text-[11px] cursor-pointer {{ $period === $key ? 'wg-segmented-item-active' : '' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <button type="button" wire:click="exportCsv" class="wg-btn-secondary">
                Ekspor Log CSV
            </button>
        </div>
    </div>

    {{-- SDG 3 Wellbeing KPIs (3 Cards + Breakdown) --}}
    <section class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="wg-card p-5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold" style="color: var(--wg-text-secondary);">Indeks Keseimbangan Tim</span>
                <span class="rounded px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
                    Stabil SDG 3
                </span>
            </div>
            <div class="text-3xl font-semibold tracking-tight" style="color: var(--wg-closed);">
                {{ $wellbeingIndex }} / 100
            </div>
            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                {{ $burnoutTrips }} trip burnout dicegah · Gangguan malam dicegah: {{ $nightPrevented }}
            </div>
        </div>

        <div class="wg-card p-5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold" style="color: var(--wg-text-secondary);">Fokus &amp; Proteksi Jev</span>
                <span class="rounded px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);">
                    {{ $savedHours }} Jam Terselamatkan
                </span>
            </div>
            <div class="text-3xl font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                {{ $rerouteCount }} REROUTE
            </div>
            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                {{ $nightPrevented }} THROTTLE ditahan ke Digest · {{ $rerouteCount }} tugas diseimbangkan ke rekan sehat
            </div>
        </div>

        <div class="wg-card p-5 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[13px] font-semibold" style="color: var(--wg-text-secondary);">Akurasi Gatekeeper Jev</span>
                <span class="rounded px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--wg-subtle); color: var(--wg-text-secondary);">
                    TypeSafe v1
                </span>
            </div>
            <div class="text-3xl font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                {{ $accuracyPct }}%
            </div>
            <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                {{ $nonOverriddenCount }} dari {{ $totalLogsCount }} keputusan diterima tanpa override manual Lead
            </div>
        </div>
    </section>

    {{-- Split Workspace --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Left Column: Chart + Sebaran Beban Tim --}}
        <div class="space-y-5 lg:col-span-5">
            <div class="wg-panel p-6 space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Grafik Beban vs Proteksi Jev (7 Hari)
                        </h2>
                        <p class="mt-0.5 text-[12px]" style="color: var(--wg-text-secondary);">
                            Perbandingan puncak beban harian tim terhadap ambang sehat {{ $workspace->red_threshold }}%
                        </p>
                    </div>
                </div>

                <div class="wg-inset p-4">
                    @if($hasWeeklyData)
                        <div class="grid grid-cols-7 gap-2 items-end h-44 pt-4">
                            @foreach($weeklyBars as $bar)
                                <div class="flex flex-col items-center gap-2 h-full justify-end">
                                    <div class="flex items-end gap-1 h-32">
                                        <div
                                            class="w-3 rounded-t transition-all"
                                            style="height: {{ $bar['peak'] > 0 ? max(6, $bar['peak']) : 0 }}%; background-color: var(--wg-subtle);"
                                            title="{{ $bar['date'] }}: Beban Puncak {{ $bar['peak'] }}% ({{ $bar['total'] }} keputusan)"
                                        ></div>
                                        <div
                                            class="w-3 rounded-t transition-all"
                                            style="height: {{ $bar['protected'] > 0 ? max(6, $bar['protected']) : 0 }}%; background-color: {{ $bar['peak'] >= $workspace->red_threshold ? 'var(--wg-closed)' : '#0066CC' }};"
                                            title="{{ $bar['date'] }}: Setelah Proteksi Jev {{ $bar['protected'] }}%"
                                        ></div>
                                    </div>
                                    <span class="text-[11px] font-semibold" style="color: var(--wg-text-secondary);" title="{{ $bar['date'] }}">
                                        {{ $bar['day'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="flex h-44 flex-col items-center justify-center text-center px-4 space-y-1.5">
                            <p class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                Belum ada data keputusan dalam 7 hari terakhir
                            </p>
                            <p class="text-[12px] max-w-xs" style="color: var(--wg-text-secondary);">
                                Grafik akan terisi otomatis setelah tiket masuk melalui Portal Lapor atau Webhook.
                            </p>
                        </div>
                    @endif
                </div>

                @if($hasWeeklyData)
                    @php
                        $peakSafe = $maxProtectedPeak < $workspace->red_threshold;
                    @endphp
                    <div
                        class="rounded-xl p-3.5 flex flex-wrap items-center justify-between gap-2 text-[12px] font-semibold"
                        style="background-color: {{ $peakSafe ? 'var(--wg-closed-bg)' : 'var(--wg-amber-bg)' }}; color: {{ $peakSafe ? 'var(--wg-closed)' : 'var(--wg-amber)' }};"
                    >
                        <span>
                            {{ $peakSafe
                                ? "Puncak beban terkendali di bawah ambang {$workspace->red_threshold}%"
                                : "Puncak beban menyentuh {$maxProtectedPeak}% (ambang {$workspace->red_threshold}%)" }}
                        </span>
                        <span>
                            {{ $weeklyProtectedCount > 0
                                ? "-{$interruptionReductionPct}% interupsi ditahan"
                                : "{$weeklyTotalDecisions} keputusan dipantau" }}
                        </span>
                    </div>
                @else
                    <div class="rounded-xl p-3.5 flex flex-wrap items-center justify-between gap-2 text-[12px] font-semibold" style="background-color: var(--wg-subtle); color: var(--wg-text-secondary);">
                        <span>Menunggu aktivitas tiket 7 hari</span>
                        <span>0 interupsi tercatat</span>
                    </div>
                @endif
            </div>

            <div class="wg-panel p-6 space-y-3">
                <h3 class="text-sm font-semibold" style="color: var(--wg-text-primary);">
                    Sebaran Beban Anggota Saat Ini
                </h3>
                <div class="space-y-3">
                    @foreach($members as $m)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-[12px]">
                                <span class="font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $m->name }} <span class="font-normal" style="color: var(--wg-text-secondary);">({{ $m->department?->value }})</span>
                                </span>
                                <span class="font-mono font-semibold" style="color: var(--wg-text-secondary);">
                                    {{ $m->active_load_pct }}%
                                </span>
                            </div>
                            <x-load-meter :percent="$m->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" size="sm" />
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Right Column: Filterable Decision Audit Ledger --}}
        <div class="wg-panel p-6 space-y-4 lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Log Audit Keputusan Jev AI
                </h2>
                <span class="rounded px-2.5 py-1 text-[11px] font-semibold" style="background-color: var(--wg-subtle); color: var(--wg-text-secondary);">
                    Catatan Permanen ({{ $logs->total() }})
                </span>
            </div>

            {{-- Filters --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <select wire:model.live="filterAction" class="wg-input !py-2 !text-xs">
                    <option value="all">Semua Aksi</option>
                    @foreach($actions as $act)
                        <option value="{{ $act->value }}">{{ $act->value }}</option>
                    @endforeach
                </select>

                <select wire:model.live="filterSource" class="wg-input !py-2 !text-xs">
                    <option value="all">Semua Sumber</option>
                    @foreach($sources as $src)
                        <option value="{{ $src->value }}">{{ $src->value }}</option>
                    @endforeach
                </select>

                <select wire:model.live="filterDepartment" class="wg-input !py-2 !text-xs">
                    <option value="all">Semua Divisi</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->value }}">{{ $dept->value }}</option>
                    @endforeach
                </select>

                <select wire:model.live="filterOverridden" class="wg-input !py-2 !text-xs">
                    <option value="all">Semua Status Override</option>
                    <option value="yes">Pernah Di-Override</option>
                    <option value="no">Keputusan Murni AI</option>
                </select>
            </div>

            {{-- Ledger Rows --}}
            <div class="space-y-2.5">
                @forelse($logs as $log)
                    <div class="wg-inset p-3.5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                                    {{ $log->created_at?->format('H:i') }} WIB | {{ $log->ticket?->tracking_code ?? 'WAF' }}
                                </span>
                                <x-status-pill :status="$log->action" />
                                <span class="rounded px-1.5 py-0.5 font-mono text-[10px] font-semibold" style="background-color: var(--wg-subtle); color: var(--wg-text-secondary);">
                                    {{ $log->decision_source?->value ?? 'fallback' }}
                                </span>
                                @if($log->overridden_at)
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold" style="background-color: var(--wg-amber-bg); color: var(--wg-amber);">
                                        OVERRIDDEN
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-3">
                                <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                                    Skor {{ number_format((float) $log->confidence, 3) }}
                                </span>
                                <button
                                    type="button"
                                    wire:click="inspectLog({{ $log->id }})"
                                    class="text-[11px] font-semibold hover:underline cursor-pointer"
                                    style="color: var(--wg-brand-soft-text);"
                                >
                                    Inspeksi JSON
                                </button>
                            </div>
                        </div>

                        <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            {{ $log->ticket?->title ?? 'Evaluasi Tiket' }}
                            @if($log->targetMember)
                                -&gt; {{ $log->targetMember->name }} ({{ $log->targetMember->department?->value }})
                            @endif
                        </div>

                        <div class="text-[11px]" style="color: var(--wg-text-secondary);">
                            {{ $log->reason_summary }}
                            @if($log->protectedMember)
                                · Melindungi: <strong>{{ $log->protectedMember->name }}</strong>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="wg-inset p-6 text-center text-[13px]" style="color: var(--wg-text-secondary);">
                        Tidak ada log keputusan yang cocok dengan filter yang dipilih.
                    </div>
                @endforelse
            </div>

            @if($logs->hasPages())
                <div class="flex items-center justify-between gap-3 pt-2 border-t" style="border-color: var(--wg-border);">
                    <span class="text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                        Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }} ({{ $logs->total() }} log)
                    </span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            wire:click="previousPage"
                            @disabled($logs->onFirstPage())
                            class="wg-btn-secondary !py-1.5 !px-3 !text-xs disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            &lt; Sebelumnya
                        </button>
                        <button
                            type="button"
                            wire:click="nextPage"
                            @disabled(! $logs->hasMorePages())
                            class="wg-btn-secondary !py-1.5 !px-3 !text-xs disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            Berikutnya &gt;
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal: JSON Snapshot Inspection --}}
    @if($inspectedLog)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" wire:click.self="closeInspection">
            <div class="wg-panel w-full max-w-2xl max-h-[85vh] overflow-y-auto p-6 space-y-4">
                <div class="flex items-center justify-between border-b pb-3" style="border-color: var(--wg-border);">
                    <div>
                        <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Inspeksi Audit JSON — {{ $inspectedLog->ticket?->tracking_code ?? 'Log #'.$inspectedLog->id }}
                        </h3>
                        <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                            Sumber: {{ $inspectedLog->decision_source?->value }} | Aksi: {{ $inspectedLog->action?->value }} | Confidence: {{ $inspectedLog->confidence }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeInspection" class="wg-btn-secondary !py-1.5 !px-3 !text-xs">
                        Tutup
                    </button>
                </div>

                @if($inspectedLog->overridden_at)
                    <div class="rounded-xl p-3 text-xs" style="background-color: var(--wg-amber-bg); color: var(--wg-amber);">
                        <strong>Manual Override:</strong> {{ $inspectedLog->override_reason }}
                        ({{ $inspectedLog->overriddenBy?->name ?? 'Lead' }}, {{ $inspectedLog->overridden_at->format('d M Y H:i') }})
                    </div>
                @endif

                <div class="space-y-2">
                    <div class="text-xs font-semibold uppercase tracking-wide" style="color: var(--wg-text-secondary);">
                        State Snapshot (Kondisi Tim Saat Keputusan)
                    </div>
                    <pre class="wg-inset p-3.5 text-xs font-mono overflow-x-auto" style="color: var(--wg-text-primary);">{{ json_encode($inspectedLog->state_snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>

                <div class="space-y-2">
                    <div class="text-xs font-semibold uppercase tracking-wide" style="color: var(--wg-text-secondary);">
                        Raw AI / Engine Response
                    </div>
                    <pre class="wg-inset p-3.5 text-xs font-mono overflow-x-auto" style="color: var(--wg-text-primary);">{{ json_encode($inspectedLog->raw_response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            </div>
        </div>
    @endif
</div>
