{{--
Tampilan halaman /cs-desk (CsDesk, wire:poll.2s) — Editorial Daylight / NightShift.
--}}
@php $tz = $workspace->timezone ?: 'Asia/Jakarta'; @endphp
<div class="space-y-6 py-1" wire:poll.2s>
    {{-- Page Header Bar --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Meja Eskalasi &amp; Triage CS
            </h1>
            <p class="mt-0.5 text-[13px]" style="color: var(--wg-text-secondary);">
                Saring komplain pelanggan sebelum mengganggu fokus tim teknis {{ $workspace->name }}.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="wg-segmented" role="group" aria-label="Filter antrean tiket CS">
                <button
                    type="button"
                    wire:click="$set('activeTab', 'monitored')"
                    aria-pressed="{{ $activeTab === 'monitored' ? 'true' : 'false' }}"
                    class="wg-segmented-item !text-[12px] tabular-nums {{ $activeTab === 'monitored' ? 'wg-segmented-item-active' : '' }}"
                >
                    Dipantau Jev ({{ $monitoredCount }})
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'triage')"
                    aria-pressed="{{ $activeTab === 'triage' ? 'true' : 'false' }}"
                    class="wg-segmented-item !text-[12px] tabular-nums {{ $activeTab === 'triage' ? 'wg-segmented-item-active' : '' }}"
                >
                    Triage Baru ({{ $triageCount }})
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'digest')"
                    aria-pressed="{{ $activeTab === 'digest' ? 'true' : 'false' }}"
                    class="wg-segmented-item !text-[12px] tabular-nums {{ $activeTab === 'digest' ? 'wg-segmented-item-active' : '' }}"
                >
                    Digest Pagi ({{ $digestCount }})
                </button>
            </div>

            <button type="button" wire:click="$set('showCreateModal', true)" class="wg-btn-primary">
                + Catat Laporan Kanal CS
            </button>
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

    {{-- Split Workspace --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Kolom Kiri: Daftar Antrean --}}
        <section class="space-y-3 lg:col-span-5" aria-label="Daftar antrean tiket">
            <div class="relative">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="searchQuery"
                    aria-label="Cari nomor tiket, pelanggan, atau alasan triage"
                    placeholder="Cari kode WAF, pelanggan, atau kata kunci..."
                    class="wg-input pr-20"
                    style="background-color: var(--wg-surface);"
                >
                <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-[11px] font-semibold tabular-nums" style="color: var(--wg-text-secondary);">
                    {{ $tickets->count() }} tiket
                </span>
            </div>

            <div class="space-y-2.5">
                @forelse($tickets as $ticket)
                    @php
                        $isSelected = $selectedTicket && $selectedTicket->id === $ticket->id;
                        $latestLog = $ticket->decisionLogs->first();
                    @endphp
                    <button
                        type="button"
                        wire:click="selectTicket({{ $ticket->id }})"
                        @if($isSelected) aria-current="true" @endif
                        class="wg-card w-full text-left p-4 space-y-2"
                        style="{{ $isSelected ? 'border-color: var(--wg-brand); background-color: var(--wg-brand-soft);' : '' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-[12px] font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $ticket->tracking_code }}
                                </span>
                                <x-status-pill :status="$latestLog?->action ?? $ticket->status" />
                            </div>
                            <span class="font-mono text-[11px] tabular-nums" style="color: var(--wg-text-secondary);">
                                {{ $ticket->created_at?->copy()->setTimezone($tz)->format('H:i') }} WIB
                            </span>
                        </div>

                        <div class="text-[14px] font-semibold leading-snug" style="color: var(--wg-text-primary);">
                            {{ $ticket->title }}
                        </div>

                        <div class="text-[12px] line-clamp-2 leading-relaxed" style="color: var(--wg-text-secondary);">
                            {{ $latestLog?->reason_summary ?? $ticket->description }}
                        </div>

                        <div class="text-[11px] font-semibold" style="color: {{ $isSelected ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-secondary)' }};">
                            {{ $ticket->reporter_name ?? 'Pelanggan' }} · {{ $ticket->assignedMember ? 'Ditangani '.$ticket->assignedMember->name : $ticket->status->labelPelapor() }}
                        </div>
                    </button>
                @empty
                    <div class="wg-panel p-6 space-y-3">
                        <div class="text-[14px] font-semibold" style="color: var(--wg-text-primary);">
                            Antrean pada tab ini kosong
                        </div>
                        <p class="text-[12px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            @if($searchQuery)
                                Tidak ada tiket yang cocok dengan kata kunci "{{ $searchQuery }}".
                            @else
                                Belum ada tiket masuk pada kategori ini. Catat laporan baru dari kanal WhatsApp, telepon, atau live chat untuk memulai triage.
                            @endif
                        </p>
                        @if($searchQuery)
                            <button type="button" wire:click="$set('searchQuery', '')" class="wg-btn-secondary">
                                Bersihkan Pencarian
                            </button>
                        @else
                            <button type="button" wire:click="$set('showCreateModal', true)" class="wg-btn-secondary">
                                + Catat Laporan Kanal CS
                            </button>
                        @endif
                    </div>
                @endforelse
            </div>
        </section>

        {{-- Kolom Kanan: Inspector Tiket --}}
        <section class="wg-panel p-6 space-y-5 lg:col-span-7" aria-label="Detail tiket terpilih">
            @if($selectedTicket)
                <div class="flex flex-wrap items-center justify-between gap-2 border-b pb-4" style="border-color: var(--wg-border);">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            {{ $selectedTicket->tracking_code }}
                        </span>
                        <x-status-pill :status="$selectedTicket->status" />
                        @if($selectedDecision)
                            <x-status-pill :status="$selectedDecision->action" />
                        @endif
                    </div>
                    <span class="font-mono text-[11px] font-medium tabular-nums" style="color: var(--wg-text-secondary);">
                        @if($selectedDecision)
                            Confidence {{ number_format((float) $selectedDecision->confidence, 3) }} ·
                        @endif
                        {{ $selectedTicket->created_at?->copy()->setTimezone($tz)->format('H:i') }} WIB
                    </span>
                </div>

                <div class="space-y-3">
                    <h2 class="text-[20px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                        {{ $selectedTicket->title }}
                    </h2>

                    <div class="wg-inset p-4 space-y-1.5">
                        <div class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">
                            Kronologi pelapor ({{ $selectedTicket->reporter_name ?? 'Pelanggan' }})
                        </div>
                        <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-primary);">
                            {{ $selectedTicket->description }}
                        </p>
                    </div>
                </div>

                {{-- Saran Jev Gatekeeper --}}
                <div class="rounded-xl p-4 space-y-1.5" style="background-color: var(--wg-brand-soft);">
                    <div class="text-[12px] font-semibold" style="color: var(--wg-brand-soft-text);">
                        Saran Jev Gatekeeper
                    </div>
                    <div class="text-[15px] font-semibold" style="color: var(--wg-text-primary);">
                        @if($selectedTicket->status === \App\Enums\TicketStatus::CS_TRIAGE)
                            Evaluasi Tier-1 di Meja CS atau Eskalasi ke WafGuard Jev
                        @elseif($selectedTicket->assignedMember)
                            Ditangani oleh {{ $selectedTicket->assignedMember->name }} ({{ $selectedTicket->assignedMember->department?->value }})
                        @else
                            {{ $selectedTicket->status->labelPelapor() }}
                        @endif
                    </div>
                    <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        {{ $selectedDecision?->reason_summary ?? 'Tiket baru dari kanal CS. Anda dapat menyelesaikannya langsung di Tier-1 atau mengirim ke Jev AI untuk routing otomatis berbasis kapasitas tim.' }}
                    </p>
                </div>

                {{-- Simulasi Dampak Beban Kandidat Penerima --}}
                @if($standbyCandidate || $busyCandidate)
                    <div class="space-y-2.5">
                        <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Proyeksi dampak beban kandidat penerima
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @if($standbyCandidate)
                                @php $afterSafe = min(100, $standbyCandidate->active_load_pct + 18); @endphp
                                <div class="wg-inset p-3.5 flex items-center gap-3" style="background-color: var(--wg-surface);">
                                    <x-load-ring :percent="$standbyCandidate->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" :size="44" />
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                            {{ $standbyCandidate->name }} · {{ $standbyCandidate->role_title }}
                                        </div>
                                        <div class="text-[12px] font-semibold tabular-nums" style="color: var(--wg-closed);">
                                            {{ $standbyCandidate->active_load_pct }}% → {{ $afterSafe }}% · Kapasitas aman
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if($busyCandidate && $busyCandidate->id !== $standbyCandidate?->id)
                                @php $afterBusy = min(100, $busyCandidate->active_load_pct + 18); @endphp
                                <div class="wg-inset p-3.5 flex items-center gap-3">
                                    <x-load-ring :percent="$busyCandidate->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" :size="44" />
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                            {{ $busyCandidate->name }} · {{ $busyCandidate->role_title }}
                                        </div>
                                        <div class="text-[12px] font-semibold tabular-nums" style="color: {{ $afterBusy >= $workspace->red_threshold ? 'var(--wg-open)' : 'var(--wg-amber)' }};">
                                            {{ $busyCandidate->active_load_pct }}% → {{ $afterBusy }}% · {{ $afterBusy >= $workspace->red_threshold ? 'Risiko overload' : 'Beban padat' }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Catatan CS --}}
                <div>
                    <label for="cs-triage-notes" class="wg-label">
                        Catatan triage CS (disertakan ke Jev AI saat eskalasi)
                    </label>
                    <textarea
                        id="cs-triage-notes"
                        wire:model="csNotes"
                        rows="2"
                        placeholder="Tambahkan hasil verifikasi pesanan, langkah Tier-1, atau konteks pelanggan..."
                        class="wg-input resize-y"
                    ></textarea>
                </div>

                {{-- Footer Actions --}}
                <div class="flex flex-wrap items-center justify-end gap-2.5 pt-1">
                    <button type="button" wire:click="saveCsNotes({{ $selectedTicket->id }})" class="wg-btn-secondary">
                        Simpan Catatan CS
                    </button>
                    <button type="button" wire:click="escalateToWafGuard({{ $selectedTicket->id }})" class="wg-btn-danger">
                        Eskalasi ke WafGuard
                    </button>
                    <button type="button" wire:click="resolveTierOne({{ $selectedTicket->id }})" class="wg-btn-primary">
                        Selesaikan di Meja CS (Tier-1)
                    </button>
                </div>
            @else
                <div class="py-10 space-y-3">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Belum ada tiket terpilih
                    </h2>
                    <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        Pilih salah satu tiket di kolom kiri untuk memeriksa kronologi dan saran Jev AI, atau catat laporan baru dari kanal CS.
                    </p>
                    <button type="button" wire:click="$set('showCreateModal', true)" class="wg-btn-primary">
                        + Catat Laporan Kanal CS
                    </button>
                </div>
            @endif
        </section>
    </div>

    {{-- Modal: Catat Laporan Kanal CS --}}
    @if($showCreateModal)
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="cs-create-modal-title"
            @keydown.escape.window="$wire.set('showCreateModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            wire:click.self="$set('showCreateModal', false)"
        >
            <div class="wg-popover w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h3 id="cs-create-modal-title" class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Catat Laporan Kanal CS
                    </h3>
                    <button type="button" wire:click="$set('showCreateModal', false)" class="text-[12px] font-semibold" style="color: var(--wg-text-secondary);">
                        Tutup
                    </button>
                </div>

                <form wire:submit="createCsTicket" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label for="cs-ticket-type" class="wg-label">Jenis tiket</label>
                            <select id="cs-ticket-type" wire:model="newTicketType" class="wg-input">
                                <option value="complaint" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Komplain</option>
                                <option value="incident" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Insiden</option>
                                <option value="bug" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Bug</option>
                                <option value="revision" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Revisi</option>
                                <option value="request" style="background-color: var(--wg-surface); color: var(--wg-text-primary);">Permintaan</option>
                            </select>
                        </div>
                        <div>
                            <label for="cs-reporter-name" class="wg-label">Nama pelanggan</label>
                            <input id="cs-reporter-name" type="text" wire:model="newReporterName" placeholder="Nama pelanggan" class="wg-input" required>
                        </div>
                    </div>

                    <div>
                        <label for="cs-new-title" class="wg-label">Ringkasan keluhan</label>
                        <input id="cs-new-title" type="text" wire:model="newTitle" placeholder="Contoh: Voucher ongkir tidak terbaca saat checkout" class="wg-input" required>
                    </div>

                    <div>
                        <label for="cs-new-desc" class="wg-label">Kronologi &amp; detail</label>
                        <textarea id="cs-new-desc" wire:model="newDescription" rows="3" placeholder="Rincian kendala pelanggan..." class="wg-input" required></textarea>
                    </div>

                    <div>
                        <label for="cs-reporter-contact" class="wg-label">Kontak pelanggan (opsional)</label>
                        <input id="cs-reporter-contact" type="text" wire:model="newReporterContact" placeholder="Email atau nomor WhatsApp" class="wg-input">
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showCreateModal', false)" class="wg-btn-secondary">Batal</button>
                        <button type="submit" class="wg-btn-primary">Simpan ke Antrean Triage</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
