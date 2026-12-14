{{--
Tampilan halaman /lapor/{slug?} (CustomerPortal) — Editorial Daylight / NightShift.
Catatan privasi: tidak menampilkan nama pribadi staf atau persentase beban internal ke pelapor publik.
--}}
<div class="space-y-6 py-1" @if($trackedTicket) wire:poll.2s @endif>
    <div class="space-y-1">
        <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
            Portal Pelaporan Cerdas ke Jev
        </h1>
        <p class="text-[13px]" style="color: var(--wg-text-secondary);">
            Kirim laporan kendala atau permintaan tanpa perlu menebak divisi tujuan atau menghubungi staf satu per satu.
        </p>
    </div>

    @if($submitFeedback)
        <div
            role="status"
            class="rounded-xl px-4 py-3 text-[13px] font-medium flex items-center justify-between gap-3"
            style="background-color: var(--wg-closed-bg); color: var(--wg-closed); border: 1px solid color-mix(in srgb, var(--wg-closed) 25%, transparent);"
        >
            <span>{{ $submitFeedback }}</span>
            <button type="button" wire:click="$set('submitFeedback', null)" class="text-[12px] font-semibold underline">Tutup</button>
        </div>
    @endif

    @if(! $workspace)
        <div class="mx-auto max-w-xl py-8">
            <section class="wg-panel p-6 sm:p-8 space-y-5">
                <div class="space-y-1">
                    <h2 class="text-lg font-semibold" style="color: var(--wg-text-primary);">
                        Masukkan Slug Portal Perusahaan
                    </h2>
                    <p class="text-[13px]" style="color: var(--wg-text-secondary);">
                        Buka tautan pelaporan resmi perusahaan Anda (contoh: <span class="font-mono">/lapor/nama-perusahaan</span>).
                    </p>
                </div>

                <form wire:submit="openPortalBySlug" class="space-y-4">
                    <div>
                        <label for="portal-slug-input" class="wg-label">Slug perusahaan</label>
                        <input
                            id="portal-slug-input"
                            type="text"
                            wire:model="portalSlugInput"
                            placeholder="nama-perusahaan"
                            class="wg-input font-mono"
                            required
                        >
                        @error('portalSlugInput') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" class="wg-btn-primary w-full py-2.5">
                        Buka Portal Perusahaan
                    </button>
                </form>
            </section>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Kolom Kiri: Form Buat Laporan Baru --}}
            <section class="wg-panel p-6 space-y-5 lg:col-span-7">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                        Buat Laporan Baru ({{ $workspace->name }})
                    </h2>
                </div>

                <form wire:submit="submitReport" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="portal-reporter" class="wg-label">Nama pelapor / pengirim</label>
                            <input
                                id="portal-reporter"
                                type="text"
                                wire:model="reporterName"
                                placeholder="Nama Anda atau Tim CS"
                                class="wg-input"
                                required
                            >
                            @error('reporterName') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="portal-contact" class="wg-label">Kontak pelapor (email / WhatsApp)</label>
                            <input
                                id="portal-contact"
                                type="text"
                                wire:model="reporterContact"
                                placeholder="pelanggan@contoh.id / 0812..."
                                class="wg-input"
                            >
                        </div>
                    </div>

                    {{-- Pilihan Kategori --}}
                    <fieldset class="space-y-2">
                        <legend class="wg-label">Kategori masalah</legend>
                        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                            @foreach([
                                'incident' => 'Darurat / Insiden',
                                'bug' => 'Kendala / Error',
                                'complaint' => 'Komplain',
                                'revision' => 'Revisi / Perubahan',
                                'request' => 'Permintaan',
                            ] as $val => $label)
                                <button
                                    type="button"
                                    wire:click="$set('ticketType', '{{ $val }}')"
                                    aria-pressed="{{ $ticketType === $val ? 'true' : 'false' }}"
                                    class="min-h-[40px] rounded-lg px-3 py-2 text-[12px] font-semibold text-center"
                                    style="background-color: {{ $ticketType === $val ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; color: {{ $ticketType === $val ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-secondary)' }}; border: 1px solid {{ $ticketType === $val ? 'var(--wg-brand)' : 'var(--wg-border)' }};"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </fieldset>

                    <div>
                        <label for="portal-title" class="wg-label">Ringkasan masalah</label>
                        <input
                            id="portal-title"
                            type="text"
                            wire:model="title"
                            placeholder="Contoh: Pembayaran tidak terverifikasi otomatis"
                            class="wg-input"
                            required
                        >
                        @error('title') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="portal-desc" class="wg-label">Detail kronologi &amp; dampak</label>
                        <textarea
                            id="portal-desc"
                            wire:model="description"
                            rows="3"
                            placeholder="Jelaskan gejala, waktu kejadian, atau nomor pesanan terkait..."
                            class="wg-input resize-y"
                            required
                        ></textarea>
                        @error('description') <p class="mt-1.5 text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p> @enderror
                    </div>

                    @if($ticketType === 'revision' || $parentTrackingCode !== '')
                        <div>
                            <label for="portal-parent-code" class="wg-label">Kode tiket induk (opsional untuk revisi lanjutan)</label>
                            <input
                                id="portal-parent-code"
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
                                Sesuaikan dengan kapasitas tim saat ini
                            </div>
                            <div class="mt-0.5 text-[12px]" style="color: var(--wg-text-secondary);">
                                Menjaga distribusi tugas agar antrean tetap terkendali dan tepat sasaran.
                            </div>
                        </div>
                        <button
                            type="button"
                            wire:click="$toggle('considerCapacity')"
                            aria-pressed="{{ $considerCapacity ? 'true' : 'false' }}"
                            aria-label="Sesuaikan routing dengan kapasitas tim saat ini"
                            class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full"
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
                                aria-label="Kode lacak tiket"
                                placeholder="Kode lacak (WAF-XXXX)"
                                class="wg-input font-mono uppercase"
                            >
                            <button type="button" wire:click="trackTicket" class="wg-btn-secondary shrink-0">
                                Lacak Kode
                            </button>
                        </div>
                        <button type="submit" class="wg-btn-primary shrink-0 px-5 py-2.5" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="submitReport">Kirim &amp; Analisa via Jev AI</span>
                            <span wire:loading wire:target="submitReport">Menganalisa...</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- Kolom Kanan: Konfirmasi Tiket & Pelacak Status Aman Privasi --}}
            <div class="space-y-5 lg:col-span-5">
                @if($trackedTicket)
                    @php
                        $statusVal = $trackedTicket->status?->value ?? 'intake';
                        $isQueued = in_array($statusVal, ['queued_digest', 'queued_break', 'parked_circuit'], true);
                        $isDone = in_array($statusVal, ['resolved', 'cs_resolved'], true);
                        $isWorking = in_array($statusVal, ['assigned', 'in_progress', 'escalated_lead', 'cs_triage'], true);
                    @endphp

                    <section class="wg-panel p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                                Konfirmasi Tiket &amp; Prioritas
                            </h2>
                            <span class="font-mono text-[12px] font-semibold" style="color: var(--wg-text-secondary);">
                                {{ $trackedTicket->tracking_code }}
                            </span>
                        </div>

                        <div class="flex items-center gap-1.5 flex-wrap">
                            <x-status-pill :status="$trackedTicket->ticket_type" />
                            <x-status-pill :status="$trackedTicket->status" />
                        </div>

                        <div
                            class="rounded-xl p-4 space-y-1.5"
                            style="background-color: {{ $isQueued ? 'var(--wg-amber-bg)' : ($isDone ? 'var(--wg-closed-bg)' : 'var(--wg-brand-soft)') }};"
                        >
                            <div
                                class="text-[12px] font-semibold"
                                style="color: {{ $isQueued ? 'var(--wg-amber)' : ($isDone ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)') }};"
                            >
                                Status respon sistem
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

                        <div class="space-y-2 pt-1">
                            <div class="flex items-center justify-between text-[12px] font-semibold">
                                <span style="color: var(--wg-text-secondary);">Progres penanganan</span>
                                <span style="color: {{ $isQueued ? 'var(--wg-amber)' : ($isDone ? 'var(--wg-closed)' : 'var(--wg-brand-soft-text)') }};">
                                    {{ $isQueued ? 'Antrean Terjadwal' : ($isDone ? 'Tuntas' : 'Sedang Ditangani') }}
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full" style="background-color: var(--wg-subtle);">
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    style="width: {{ $isDone ? '100%' : ($isWorking ? '68%' : '35%') }}; background-color: {{ $isQueued ? 'var(--wg-amber)' : ($isDone ? 'var(--wg-closed)' : 'var(--wg-brand)') }};"
                                ></div>
                            </div>
                        </div>
                    </section>

                    <section class="wg-panel p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                                Riwayat Status Pelapor
                            </h2>
                            <span class="text-[11px] font-medium" style="color: var(--wg-text-secondary);">
                                Diperbarui otomatis
                            </span>
                        </div>

                        @php $tz = $workspace->timezone ?: 'Asia/Jakarta'; @endphp
                        <ol class="space-y-2.5">
                            <li class="wg-inset p-3.5 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md font-mono text-[11px] font-semibold"
                                        style="background-color: var(--wg-closed-bg); color: var(--wg-closed);"
                                    >01</span>
                                    <span class="text-[13px] font-medium" style="color: var(--wg-text-primary);">
                                        Laporan diterima dan tercatat di sistem
                                    </span>
                                </div>
                                <span class="font-mono text-[11px] shrink-0 tabular-nums" style="color: var(--wg-text-secondary);">
                                    {{ $trackedTicket->created_at?->copy()->setTimezone($tz)->format('H:i') }} WIB
                                </span>
                            </li>

                            <li
                                class="rounded-xl p-3.5 flex items-center justify-between gap-3"
                                style="background-color: {{ $isWorking || $isDone ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; border: 1px solid var(--wg-border);"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md font-mono text-[11px] font-semibold"
                                        style="background-color: {{ $isWorking || $isDone ? 'var(--wg-brand)' : 'var(--wg-subtle)' }}; color: {{ $isWorking || $isDone ? '#FFFFFF' : 'var(--wg-text-secondary)' }};"
                                    >02</span>
                                    <span class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                        {{ $trackedTicket->status->labelPelapor() }}
                                    </span>
                                </div>
                                <span class="text-[11px] font-semibold shrink-0" style="color: var(--wg-brand-soft-text);">
                                    {{ $isDone ? 'Selesai' : ($isQueued ? 'Terjadwal' : 'Aktif') }}
                                </span>
                            </li>

                            <li
                                class="rounded-xl p-3.5 flex items-center justify-between gap-3"
                                style="background-color: {{ $isDone ? 'var(--wg-closed-bg)' : 'var(--wg-canvas)' }}; border: 1px solid var(--wg-border);"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md font-mono text-[11px] font-semibold"
                                        style="background-color: {{ $isDone ? 'var(--wg-closed)' : 'var(--wg-subtle)' }}; color: {{ $isDone ? '#FFFFFF' : 'var(--wg-text-secondary)' }};"
                                    >03</span>
                                    <span class="text-[13px] font-medium" style="color: var(--wg-text-primary);">
                                        Selesai diperiksa dan diverifikasi oleh tim
                                    </span>
                                </div>
                                <span class="font-mono text-[11px] font-semibold shrink-0 tabular-nums" style="color: {{ $isDone ? 'var(--wg-closed)' : 'var(--wg-text-secondary)' }};">
                                    {{ $isDone ? ($trackedTicket->resolved_at?->copy()->setTimezone($tz)->format('H:i').' WIB') : 'Menunggu' }}
                                </span>
                            </li>
                        </ol>
                    </section>
                @else
                    <section class="wg-panel p-8 space-y-2">
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Belum Ada Tiket Dipilih
                        </h2>
                        <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            Kirim laporan baru melalui formulir di sebelah kiri, atau masukkan kode lacak (misalnya <span class="font-mono font-semibold">WAF-XXXX</span>) untuk memantau status tiket secara langsung.
                        </p>
                    </section>
                @endif
            </div>
        </div>
    @endif
</div>
