{{--
INSTRUKSI WIBI (Branch: feat/frontend-ui)
---------------------------------------------------------------------------
Tampilan halaman `/lapor/{slug?}` (CustomerPortal) sesuai 03 - Portal Pelaporan di UIUXWAFGUARD.figcraft.
Catatan privasi: tidak menampilkan nama pribadi staf atau % beban internal ke pelapor publik.
--}}
<div class="space-y-5 py-1" wire:poll.2s>
    {{-- Page Header Bar --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                Portal Pelaporan Cerdas ke Jev
            </h1>
            <p class="mt-0.5 text-[13px]" style="color: var(--wg-text-secondary);">
                Pelapor tidak perlu menebak divisi teknis atau mengirim pesan terpisah ke developer
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span
                class="inline-flex items-center rounded-lg px-3 py-1.5 text-[11px] font-semibold"
                style="background-color: var(--wg-surface); border: 1px solid var(--wg-border); color: var(--wg-closed);"
            >
                Webhook HMAC-SHA256 Aktif
            </span>
        </div>
    </div>

    @if($submitFeedback)
        <div class="rounded-xl px-4 py-3 text-[13px] font-semibold flex items-center justify-between gap-3" style="background-color: var(--wg-closed-bg); color: var(--wg-closed);">
            <span>{{ $submitFeedback }}</span>
            <button type="button" wire:click="$set('submitFeedback', null)" class="text-xs underline cursor-pointer">Tutup</button>
        </div>
    @endif

    @if(! $workspace)
        <div class="mx-auto max-w-xl py-8">
            <div class="wg-panel p-6 sm:p-8 space-y-4">
                <div>
                    <h2 class="text-lg font-semibold" style="color: var(--wg-text-primary);">
                        Masukkan Slug Portal Perusahaan
                    </h2>
                    <p class="mt-1 text-[13px]" style="color: var(--wg-text-secondary);">
                        Buka tautan pelaporan resmi perusahaan Anda (contoh: <span class="font-mono">/lapor/nama-perusahaan</span>).
                    </p>
                </div>

                <form wire:submit="openPortalBySlug" class="space-y-3">
                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            SLUG PERUSAHAAN
                        </label>
                        <input
                            type="text"
                            wire:model="portalSlugInput"
                            placeholder="nama-perusahaan"
                            class="mt-1 w-full bg-transparent font-mono text-[13px] font-semibold focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('portalSlugInput') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="wg-btn-primary w-full py-2.5">
                        Buka Portal Perusahaan &gt;
                    </button>
                </form>
            </div>
        </div>
    @else
        {{-- Split Workspace --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
        {{-- Left Column: Form Buat Laporan Baru --}}
        <div class="wg-panel p-6 space-y-5 lg:col-span-7">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                    Buat Laporan Baru ({{ $workspace->name }})
                </h2>
                <span
                    class="rounded px-2.5 py-1 text-[11px] font-semibold"
                    style="background-color: var(--wg-brand-soft); color: var(--wg-brand-soft-text);"
                >
                    SLA Triage &lt; 300 ms
                </span>
            </div>

            <form wire:submit="submitReport" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            PELAPOR / PENGIRIM
                        </label>
                        <input
                            type="text"
                            wire:model="reporterName"
                            placeholder="Nama Anda atau Tim CS"
                            class="mt-1 w-full bg-transparent text-[13px] font-semibold focus:outline-none"
                            style="color: var(--wg-text-primary);"
                            required
                        >
                        @error('reporterName') <p class="mt-1 text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div class="wg-inset p-3.5">
                        <label class="block text-[11px] font-semibold tracking-wide" style="color: var(--wg-text-secondary);">
                            KONTAK PELAPOR (EMAIL / WA)
                        </label>
                        <input
                            type="text"
                            wire:model="reporterContact"
                            placeholder="pelanggan@contoh.id / 0812..."
                            class="mt-1 w-full bg-transparent text-[13px] font-semibold focus:outline-none"
                            style="color: var(--wg-text-primary);"
                        >
                    </div>
                </div>

                {{-- Category Picker --}}
                <div class="space-y-2">
                    <label class="block text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                        Kategori Masalah (Diklasifikasikan Otomatis oleh Jev)
                    </label>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        @foreach([
                            'incident' => 'Insiden / Sistem',
                            'bug' => 'Bug Tampilan',
                            'complaint' => 'Komplain CS',
                            'revision' => 'Revisi Data',
                            'request' => 'Permintaan',
                        ] as $val => $label)
                            <button
                                type="button"
                                wire:click="$set('ticketType', '{{ $val }}')"
                                class="rounded-xl px-3 py-2.5 text-[12px] font-semibold text-center transition cursor-pointer"
                                style="background-color: {{ $ticketType === $val ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; color: {{ $ticketType === $val ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-secondary)' }}; border: 1px solid {{ $ticketType === $val ? 'color-mix(in srgb, var(--wg-brand) 40%, transparent)' : 'var(--wg-border)' }};"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                        Ringkasan Masalah
                    </label>
                    <input
                        type="text"
                        wire:model="title"
                        placeholder="Contoh: Pembayaran tidak terverifikasi otomatis"
                        class="wg-input"
                        required
                    >
                    @error('title') <p class="text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                        Detail Kronologi &amp; Dampak Pelanggan
                    </label>
                    <textarea
                        wire:model="description"
                        rows="3"
                        placeholder="Jelaskan gejala, waktu kejadian, atau nomor pesanan terkait..."
                        class="wg-input resize-y"
                        required
                    ></textarea>
                    @error('description') <p class="text-[11px] font-semibold" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                </div>

                @if($ticketType === 'revision' || $parentTrackingCode !== '')
                    <div class="space-y-1.5">
                        <label class="block text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Kode Tiket Induk (Opsional untuk Revisi Lanjutan)
                        </label>
                        <input
                            type="text"
                            wire:model="parentTrackingCode"
                            placeholder="Contoh: WAF-N002"
                            class="wg-input font-mono uppercase"
                        >
                    </div>
                @endif

                <div class="wg-inset p-3.5 flex items-center justify-between gap-4">
                    <div>
                        <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                            Pertimbangkan kapasitas tim real-time saat routing
                        </div>
                        <div class="mt-0.5 text-[11px]" style="color: var(--wg-text-secondary);">
                            Mencegah beban berlebih masuk ke anggota di atas ambang {{ $workspace->red_threshold }}%
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="$toggle('considerCapacity')"
                        class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors cursor-pointer"
                        style="background-color: {{ $considerCapacity ? 'var(--wg-closed)' : 'var(--wg-subtle)' }};"
                    >
                        <span
                            class="inline-block h-5 w-5 rounded-full bg-white transition-transform"
                            style="transform: translateX({{ $considerCapacity ? '24px' : '4px' }});"
                        ></span>
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                    <div class="flex-1 flex items-center gap-2">
                        <input
                            type="text"
                            wire:model="lookupInput"
                            wire:keydown.enter.prevent="trackTicket"
                            placeholder="Kode Lacak (cth: WAF-XXXX)"
                            class="wg-input font-mono uppercase"
                        >
                        <button type="button" wire:click="trackTicket" class="wg-btn-secondary shrink-0">
                            Lacak Kode Tiket
                        </button>
                    </div>
                    <button type="submit" class="wg-btn-primary shrink-0 px-5 py-3" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="submitReport">Kirim &amp; Analisa via Jev AI</span>
                        <span wire:loading wire:target="submitReport">Menganalisa...</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Right Column: Live Ticket Confirmation & Reporter-Safe Status Tracker --}}
        <div class="space-y-5 lg:col-span-5">
            @if($trackedTicket)
                @php
                    $statusVal = $trackedTicket->status?->value ?? 'intake';
                    $isQueued = in_array($statusVal, ['queued_digest', 'queued_break', 'parked_circuit'], true);
                    $isDone = in_array($statusVal, ['resolved', 'cs_resolved'], true);
                    $isWorking = in_array($statusVal, ['assigned', 'in_progress', 'escalated_lead', 'cs_triage'], true);
                @endphp

                <div class="wg-panel p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Konfirmasi Tiket &amp; Prioritas
                        </h2>
                        <span
                            class="rounded px-2.5 py-1 text-[11px] font-semibold"
                            style="background-color: var(--wg-closed-bg); color: var(--wg-closed);"
                        >
                            Otomatis Terverifikasi
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <div class="flex items-center gap-1.5">
                            <x-status-pill :status="$trackedTicket->ticket_type" />
                            <x-status-pill :status="$trackedTicket->status" />
                        </div>
                        <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                            Kode Lacak: {{ $trackedTicket->tracking_code }}
                        </span>
                    </div>

                    <div
                        class="rounded-2xl p-4 space-y-1.5"
                        style="background-color: {{ $isQueued ? 'var(--wg-amber-bg)' : ($isDone ? 'var(--wg-closed-bg)' : 'var(--wg-brand-soft)') }};"
                    >
                        <div
                            class="text-[11px] font-semibold tracking-wide"
                            style="color: {{ $isQueued ? 'var(--wg-amber)' : ($isDone ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)') }};"
                        >
                            RINGKASAN RESPON SISTEM
                        </div>
                        <div class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            {{ $trackedTicket->status->labelPelapor() }}
                        </div>
                        <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            @if($isQueued)
                                Laporan Anda telah dicatat sistem dan dijadwalkan masuk pada sesi penanganan kerja berikutnya agar kualitas pengerjaan tetap terjaga.
                            @elseif($isDone)
                                Laporan Anda telah selesai ditangani oleh tim terkait. Terima kasih telah menunggu.
                            @else
                                Laporan Anda sudah dicatat sistem dan masuk jalur penanganan tim terkait tanpa perlu menghubungi staf secara manual.
                            @endif
                        </p>
                    </div>

                    <div class="wg-inset p-3.5 space-y-2">
                        <div class="flex items-center justify-between text-[11px] font-semibold">
                            <span style="color: var(--wg-text-secondary);">Target Respon Layanan</span>
                            <span style="color: {{ $isQueued ? 'var(--wg-amber)' : 'var(--wg-closed)' }};">
                                {{ $isQueued ? 'Antrean Terjadwal' : ($isDone ? 'Tuntas' : 'SLA < 30 Menit (Aktif)') }}
                            </span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full" style="background-color: var(--wg-subtle);">
                            <div
                                class="h-full rounded-full transition-all duration-300"
                                style="width: {{ $isDone ? '100%' : ($isWorking ? '68%' : '35%') }}; background-color: {{ $isQueued ? 'var(--wg-amber)' : ($isDone ? 'var(--wg-closed)' : '#0066CC') }};"
                            ></div>
                        </div>
                    </div>
                </div>

                <div class="wg-panel p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Tampilan Status Untuk Pelapor
                        </h2>
                        <span class="text-[11px] font-semibold" style="color: var(--wg-text-secondary);">
                            Pembaruan Live
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        <div class="wg-inset p-3.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="h-2.5 w-2.5 rounded-full" style="background-color: var(--wg-closed);"></span>
                                <span class="text-[13px] font-medium" style="color: var(--wg-text-primary);">
                                    Laporan Anda kami terima dan masuk antrean
                                </span>
                            </div>
                            <span class="font-mono text-[11px]" style="color: var(--wg-text-secondary);">
                                {{ $trackedTicket->created_at?->format('H:i') }} WIB
                            </span>
                        </div>

                        <div
                            class="rounded-xl p-3.5 flex items-center justify-between gap-3"
                            style="background-color: {{ $isWorking || $isDone ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; border: 1px solid var(--wg-border);"
                        >
                            <div class="flex items-center gap-2.5">
                                <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $isWorking || $isDone ? '#0066CC' : 'var(--wg-subtle)' }};"></span>
                                <span class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $trackedTicket->status->labelPelapor() }}
                                </span>
                            </div>
                            <span class="text-[11px] font-semibold" style="color: var(--wg-brand-soft-text);">
                                {{ $isDone ? 'Selesai' : ($isQueued ? 'Terjadwal' : 'Sedang Aktif') }}
                            </span>
                        </div>

                        <div
                            class="rounded-xl p-3.5 flex items-center justify-between gap-3"
                            style="background-color: {{ $isDone ? 'var(--wg-closed-bg)' : 'var(--wg-canvas)' }}; border: 1px solid var(--wg-border);"
                        >
                            <div class="flex items-center gap-2.5">
                                <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $isDone ? 'var(--wg-closed)' : 'var(--wg-subtle)' }};"></span>
                                <span class="text-[13px] font-medium" style="color: var(--wg-text-primary);">
                                    Selesai diperiksa dan diverifikasi oleh tim kami
                                </span>
                            </div>
                            <span class="text-[11px] font-semibold" style="color: {{ $isDone ? 'var(--wg-closed)' : 'var(--wg-text-secondary)' }};">
                                {{ $isDone ? ($trackedTicket->resolved_at?->format('H:i').' WIB') : 'Menunggu' }}
                            </span>
                        </div>
                    </div>
                </div>
            @else
                <div class="wg-panel p-8 text-center space-y-2">
                    <div class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Belum Ada Tiket Dipilih
                    </div>
                    <p class="text-[13px]" style="color: var(--wg-text-secondary);">
                        Kirim laporan di sebelah kiri atau masukkan kode lacak (misal <span class="font-mono font-semibold">WAF-XXXX</span>) untuk memantau status secara langsung.
                    </p>
                </div>
            @endif
        </div>
    </div>
    @endif
</div>
