{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/cs-desk` (CsDesk) sesuai 04 - Meja Eskalasi CS di UIUXWAFGUARD.figcraft.
--}}
<div class="space-y-5 py-1" wire:poll.2s>
    {{-- Page Header Bar --}}
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Meja Eskalasi &amp; Triage CS
            </h1>
            <p class="mt-0.5 text-[13px]" style="color: var(--wg-text-secondary);">
                Saring komplain pelanggan sebelum mengganggu fokus tim teknis {{ $workspace->name }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="wg-segmented">
                <button
                    type="button"
                    wire:click="$set('activeTab', 'monitored')"
                    class="wg-segmented-item !text-[11px] cursor-pointer {{ $activeTab === 'monitored' ? 'wg-segmented-item-active' : '' }}"
                >
                    Dipantau Jev ({{ $monitoredCount }})
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'triage')"
                    class="wg-segmented-item !text-[11px] cursor-pointer {{ $activeTab === 'triage' ? 'wg-segmented-item-active' : '' }}"
                >
                    Triage Baru ({{ $triageCount }})
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'digest')"
                    class="wg-segmented-item !text-[11px] cursor-pointer {{ $activeTab === 'digest' ? 'wg-segmented-item-active' : '' }}"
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
        <div class="rounded-xl px-4 py-3 text-[13px] font-semibold flex items-center justify-between gap-3" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
            <span>{{ $flashMessage }}</span>
            <button type="button" wire:click="$set('flashMessage', null)" class="text-xs underline cursor-pointer">Tutup</button>
        </div>
    @endif

    {{-- Split Workspace --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Left Queue Column --}}
        <div class="space-y-3 lg:col-span-5">
            <div class="wg-card px-4 py-2.5 flex items-center justify-between gap-2">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="searchQuery"
                    placeholder="Cari nomor tiket WAF, pelanggan, atau alasan triage..."
                    class="w-full bg-transparent text-[13px] focus:outline-none"
                    style="color: var(--wg-text-primary);"
                >
                <span class="shrink-0 text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                    {{ $tickets->count() }} Tiket
                </span>
            </div>

            <div class="space-y-3">
                @forelse($tickets as $ticket)
                    @php
                        $isSelected = $selectedTicket && $selectedTicket->id === $ticket->id;
                        $latestLog = $ticket->decisionLogs->first();
                    @endphp
                    <button
                        type="button"
                        wire:click="selectTicket({{ $ticket->id }})"
                        class="wg-card w-full text-left p-4 space-y-2 transition cursor-pointer {{ $isSelected ? 'ring-2 ring-[#0066CC]' : 'hover:opacity-95' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $ticket->tracking_code }}
                                </span>
                                <x-status-pill :status="$latestLog?->action ?? $ticket->status" />
                            </div>
                            <span class="font-mono text-[11px]" style="color: var(--wg-text-secondary);">
                                {{ $ticket->created_at?->format('H:i') }} WIB
                            </span>
                        </div>

                        <div class="text-[15px] font-semibold leading-snug" style="color: var(--wg-text-primary);">
                            {{ $ticket->title }}
                        </div>

                        <div class="text-[12px] line-clamp-2" style="color: var(--wg-text-secondary);">
                            {{ $latestLog?->reason_summary ?? $ticket->description }}
                        </div>

                        <div class="text-[11px] font-semibold" style="color: {{ $isSelected ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-secondary)' }};">
                            {{ $ticket->reporter_name ?? 'Pelanggan' }} | {{ $ticket->assignedMember ? 'Ditangani '.$ticket->assignedMember->name : $ticket->status->labelPelapor() }}
                        </div>
                    </button>
                @empty
                    <div class="wg-card p-6 text-center text-[13px]" style="color: var(--wg-text-secondary);">
                        Tidak ada tiket di tab ini.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Right Inspector Column --}}
        <div class="wg-panel p-6 space-y-5 lg:col-span-7">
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
                    <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                        @if($selectedDecision)
                            Confidence {{ number_format((float) $selectedDecision->confidence, 3) }} |
                        @endif
                        {{ $selectedTicket->created_at?->format('H:i') }} WIB
                    </span>
                </div>

                <div class="space-y-3">
                    <h2 class="text-[20px] sm:text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                        {{ $selectedTicket->title }}
                    </h2>

                    <div class="wg-inset p-4 space-y-1.5">
                        <div class="text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            KRONOLOGI PELAPOR &amp; PELANGGAN ({{ strtoupper($selectedTicket->reporter_name ?? 'Pelanggan') }})
                        </div>
                        <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-primary);">
                            {{ $selectedTicket->description }}
                        </p>
                    </div>
                </div>

                {{-- Saran Jev Gatekeeper --}}
                <div class="rounded-2xl p-4 space-y-1.5" style="background-color: var(--wg-brand-soft);">
                    <div class="text-[11px] font-semibold tracking-wide" style="color: var(--wg-brand-soft-text);">
                        SARAN JEV GATEKEEPER
                    </div>
                    <div class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        @if($selectedTicket->status === \App\Enums\TicketStatus::CS_TRIAGE)
                            Evaluasi Tier-1 di Meja CS atau Eskalasi ke WafGuard Jev
                        @elseif($selectedTicket->assignedMember)
                            Ditangani oleh {{ $selectedTicket->assignedMember->name }} ({{ $selectedTicket->assignedMember->department?->value }})
                        @else
                            {{ $selectedTicket->status->labelPelapor() }}
                        @endif
                    </div>
                    <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                        {{ $selectedDecision?->reason_summary ?? 'Tiket baru dari kanal CS. Anda bisa menyelesaikannya langsung di Tier-1 atau mengirim ke Jev AI untuk routing otomatis berbasis kapasitas tim.' }}
                    </p>
                </div>

                {{-- Simulasi Dampak Beban Kandidat Penerima --}}
                @if($standbyCandidate || $busyCandidate)
                    <div class="space-y-2.5">
                        <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Simulasi Dampak Beban Kandidat Penerima
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @if($standbyCandidate)
                                @php $afterSafe = min(100, $standbyCandidate->active_load_pct + 18); @endphp
                                <div class="wg-inset p-3.5 flex items-center gap-3" style="background-color: var(--wg-surface);">
                                    <x-load-ring :percent="$standbyCandidate->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" :size="44" />
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                            {{ $standbyCandidate->name }} | {{ $standbyCandidate->role_title }}
                                        </div>
                                        <div class="text-[11px] font-semibold" style="color: var(--wg-closed);">
                                            {{ $standbyCandidate->active_load_pct }}% -&gt; {{ $afterSafe }}% | Kapasitas Aman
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
                                            {{ $busyCandidate->name }} | {{ $busyCandidate->role_title }}
                                        </div>
                                        <div class="text-[11px] font-semibold" style="color: {{ $afterBusy >= $workspace->red_threshold ? 'var(--wg-open)' : 'var(--wg-amber)' }};">
                                            {{ $busyCandidate->active_load_pct }}% -&gt; {{ $afterBusy }}% | {{ $afterBusy >= $workspace->red_threshold ? 'Risiko Overload' : 'Beban Padat' }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Catatan CS --}}
                <div class="space-y-1.5">
                    <label class="block text-[12px] font-semibold" style="color: var(--wg-text-secondary);">
                        Catatan Triage CS (Disertakan ke Jev AI saat eskalasi)
                    </label>
                    <textarea
                        wire:model="csNotes"
                        rows="2"
                        placeholder="Tambahkan hasil verifikasi order, langkah Tier-1, atau konteks pelanggan..."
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
                <div class="py-12 text-center text-[13px]" style="color: var(--wg-text-secondary);">
                    Pilih tiket di panel kiri atau catat laporan kanal CS baru.
                </div>
            @endif
        </div>
    </div>

    {{-- Modal: Catat Laporan Kanal CS --}}
    @if($showCreateModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" wire:click.self="$set('showCreateModal', false)">
            <div class="wg-panel w-full max-w-lg p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Catat Laporan Kanal CS (WhatsApp / Telepon / Live Chat)
                    </h3>
                    <button type="button" wire:click="$set('showCreateModal', false)" class="text-xs font-semibold cursor-pointer" style="color: var(--wg-text-secondary);">
                        Tutup
                    </button>
                </div>

                <form wire:submit="createCsTicket" class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Jenis Tiket</label>
                            <select wire:model="newTicketType" class="wg-input">
                                <option value="complaint">Komplain</option>
                                <option value="incident">Insiden</option>
                                <option value="bug">Bug</option>
                                <option value="revision">Revisi</option>
                                <option value="request">Permintaan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Nama Pelanggan</label>
                            <input type="text" wire:model="newReporterName" placeholder="Nama Pelanggan" class="wg-input" required>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Ringkasan Keluhan</label>
                        <input type="text" wire:model="newTitle" placeholder="Contoh: Voucher ongkir tidak terbaca saat checkout" class="wg-input" required>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Kronologi &amp; Detail</label>
                        <textarea wire:model="newDescription" rows="3" placeholder="Rincian kendala pelanggan..." class="wg-input" required></textarea>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold mb-1" style="color: var(--wg-text-secondary);">Kontak (Opsional)</label>
                        <input type="text" wire:model="newReporterContact" placeholder="Email / No. WA" class="wg-input">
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
