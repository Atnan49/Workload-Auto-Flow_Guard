{{--
Tampilan halaman /workspace (FocusWorkspace, wire:poll.2s) — Editorial Daylight / NightShift.
--}}
<div class="space-y-6 py-1" wire:poll.2s>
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

    @if($activeMember)
        @php
            $tz = $workspace->timezone ?: 'Asia/Jakarta';
            $primaryTicket = $activeQueue->first();
            $otherTickets = $activeQueue->slice(1);
            $loadPoint = number_format(($activeMember->active_load_pct / 100) * 5, 1);
            $isDeepFocus = $activeMember->deep_focus_until && $activeMember->deep_focus_until->isFuture();
            $isCooldown = $activeMember->cooldown_until && $activeMember->cooldown_until->isFuture();
            $savedMinutes = $activeMember->protected_count * 15;
            $currentAvailability = $activeMember->availability_status ?? \App\Enums\MemberAvailability::AVAILABLE;
            $isMemberUnavailable = ! $activeMember->isAvailable();
        @endphp

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Kolom Kiri: Fokus & Tugas Aktif --}}
            <div class="space-y-5 lg:col-span-7">
                {{-- Header + Member Switcher --}}
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-[22px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                            Workspace Fokus Pribadi
                        </h1>
                        <p class="mt-0.5 text-[13px]" style="color: var(--wg-text-secondary);">
                            {{ $activeMember->name }} ({{ $activeMember->role_title }} · {{ $activeMember->department?->value }}) · Satu tugas aktif agar fokus terjaga
                        </p>
                    </div>

                    @if($canSwitchMember && $allMembers->count() > 1)
                        <div class="shrink-0">
                            <select
                                aria-label="Pilih Anggota Workspace"
                                wire:change="selectMember($event.target.value)"
                                class="wg-input !w-auto min-w-[200px]"
                                style="background-color: var(--wg-surface);"
                            >
                                @foreach($allMembers as $m)
                                    <option
                                        value="{{ $m->id }}"
                                        @selected($m->id === $activeMember->id)
                                        style="background-color: var(--wg-surface); color: var(--wg-text-primary);"
                                    >
                                        Lihat {{ $m->name }} ({{ $m->is_standby ? 'Standby' : $m->department?->value }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                {{-- Strip Kapasitas Pribadi --}}
                <section class="wg-panel p-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4 min-w-0">
                        <x-load-ring :percent="$activeMember->active_load_pct" :amber="$workspace->amber_threshold" :red="$workspace->red_threshold" :size="56" />
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-base font-semibold tabular-nums" style="color: var(--wg-text-primary);">
                                    Kapasitas Harian: {{ $loadPoint }} / 5.0 Poin
                                </span>
                                <x-circuit-badge :state="$activeMember->circuit_state" />
                            </div>
                            <p class="text-[13px]" style="color: var(--wg-text-secondary);">
                                @if($isMemberUnavailable)
                                    {{ $currentAvailability->label() }}{{ $activeMember->availability_note ? ' — '.$activeMember->availability_note : ' · Penugasan baru ditahan Jev' }}
                                @elseif($isDeepFocus)
                                    Deep Focus aktif hingga {{ $activeMember->deep_focus_until->copy()->setTimezone($tz)->format('H:i') }} WIB · Tugas rutin ditahan ke antrean jeda
                                @elseif($isCooldown)
                                    Fase Cooldown pemulihan aktif hingga {{ $activeMember->cooldown_until->copy()->setTimezone($tz)->format('H:i') }} WIB
                                @else
                                    Pelindung kapasitas aktif · Tugas rutin otomatis disaring Jev
                                @endif
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        wire:click="$toggle('guardActive')"
                        aria-pressed="{{ $guardActive ? 'true' : 'false' }}"
                        aria-label="Aktifkan pelindung fokus"
                        class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full"
                        style="background-color: {{ $guardActive ? 'var(--wg-closed)' : 'var(--wg-subtle)' }};"
                        title="Toggle Lindung Fokus"
                    >
                        <span
                            class="inline-block h-5 w-5 rounded-full bg-white transition-transform"
                            style="transform: translateX({{ $guardActive ? '24px' : '4px' }});"
                        ></span>
                    </button>
                </section>

                {{-- Pelaporan Kondisi Kerja Karyawan --}}
                <form wire:submit="updateAvailability" class="wg-panel p-5 space-y-4">
                    @php
                        $availPillBg = match ($currentAvailability) {
                            \App\Enums\MemberAvailability::SICK => 'var(--wg-open-bg)',
                            \App\Enums\MemberAvailability::UNAVAILABLE => 'var(--wg-amber-bg)',
                            default => 'var(--wg-closed-bg)',
                        };
                        $availPillColor = match ($currentAvailability) {
                            \App\Enums\MemberAvailability::SICK => 'var(--wg-open)',
                            \App\Enums\MemberAvailability::UNAVAILABLE => 'var(--wg-amber)',
                            default => 'var(--wg-closed)',
                        };
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold" style="color: var(--wg-text-primary);">
                                Laporkan Kondisi Kerja
                            </h2>
                            <p class="mt-0.5 text-[12px]" style="color: var(--wg-text-secondary);">
                                Saat sedang sakit atau tidak bisa bekerja, Jev AI otomatis menghentikan penugasan baru ke Anda.
                            </p>
                        </div>
                        <span
                            class="rounded-md px-2.5 py-1 text-[11px] font-semibold"
                            style="background-color: {{ $availPillBg }}; color: {{ $availPillColor }};"
                        >
                            {{ $currentAvailability->label() }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2" role="group" aria-label="Pilih kondisi ketersediaan kerja">
                        @foreach($availabilityOptions as $option)
                            @php
                                $isPicked = $availabilityStatus === $option->value;
                            @endphp
                            <button
                                type="button"
                                wire:click="$set('availabilityStatus', '{{ $option->value }}')"
                                aria-pressed="{{ $isPicked ? 'true' : 'false' }}"
                                class="min-h-[42px] rounded-lg px-3.5 py-2 text-[12px] font-semibold text-left"
                                style="background-color: {{ $isPicked ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; color: {{ $isPicked ? 'var(--wg-brand-soft-text)' : 'var(--wg-text-primary)' }}; border: 1px solid {{ $isPicked ? 'var(--wg-brand)' : 'var(--wg-border)' }};"
                            >
                                {{ $option->label() }}
                            </button>
                        @endforeach
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <input
                            id="availability-note-input"
                            type="text"
                            wire:model="availabilityNote"
                            aria-label="Catatan kondisi kerja"
                            maxlength="200"
                            placeholder="Catatan singkat untuk tim (opsional, mis. sedang demam atau izin keluarga)"
                            class="wg-input flex-1"
                        >
                        <button type="submit" class="wg-btn-primary shrink-0 px-4">
                            Simpan Kondisi
                        </button>
                    </div>
                    @error('availabilityNote')
                        <p class="text-[12px] font-medium" style="color: var(--wg-open);">{{ $message }}</p>
                    @enderror
                </form>

                {{-- Kartu Fokus Tunggal --}}
                @if($primaryTicket)
                    <section class="wg-panel p-6 space-y-5">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono text-xs font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $primaryTicket->tracking_code }}
                                </span>
                                <x-status-pill :status="$primaryTicket->ticket_type" />
                                <x-status-pill :status="$primaryTicket->status" />
                            </div>
                            <span class="font-mono text-[11px] font-medium tabular-nums" style="color: var(--wg-text-secondary);">
                                Diterima {{ $primaryTicket->created_at?->copy()->setTimezone($tz)->format('H:i') }} WIB · Bobot {{ $primaryTicket->cognitive_weight }}/5
                            </span>
                        </div>

                        <div class="space-y-3">
                            <h2 class="text-[20px] font-semibold tracking-tight" style="color: var(--wg-text-primary);">
                                {{ $primaryTicket->title }}
                            </h2>
                            <div class="wg-inset p-4 text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                                {{ $primaryTicket->description }}
                            </div>
                        </div>

                        {{-- Tahapan Fokus --}}
                        <div class="space-y-2">
                            <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                Langkah fokus saat ini
                            </div>
                            <div class="wg-inset p-3 flex items-center justify-between gap-2 text-[13px]">
                                <span style="color: var(--wg-text-primary);">1. Evaluasi Jev &amp; penugasan ke {{ $activeMember->name }}</span>
                                <span class="text-[11px] font-semibold shrink-0" style="color: var(--wg-closed);">Selesai</span>
                            </div>
                            <div
                                class="rounded-lg p-3 flex items-center justify-between gap-2 text-[13px]"
                                style="background-color: {{ $primaryTicket->status === \App\Enums\TicketStatus::IN_PROGRESS ? 'var(--wg-brand-soft)' : 'var(--wg-canvas)' }}; border: 1px solid var(--wg-border);"
                            >
                                <span class="font-semibold" style="color: var(--wg-text-primary);">
                                    2. Eksekusi fokus terisolasi tanpa gangguan non-kritis
                                </span>
                                <span class="text-[11px] font-semibold shrink-0" style="color: var(--wg-brand-soft-text);">
                                    {{ $primaryTicket->status === \App\Enums\TicketStatus::IN_PROGRESS ? 'Sedang dikerjakan' : 'Siap dimulai' }}
                                </span>
                            </div>
                            <div class="wg-inset p-3 flex items-center justify-between gap-2 text-[13px]">
                                <span style="color: var(--wg-text-secondary);">3. Catat hasil &amp; konfirmasi penyelesaian untuk pelapor</span>
                                <span class="text-[11px] shrink-0" style="color: var(--wg-text-secondary);">Menunggu</span>
                            </div>
                        </div>

                        {{-- Catatan Penyelesaian --}}
                        <div>
                            <label for="workspace-resolution-note" class="wg-label">
                                Catatan penyelesaian (disimpan saat menandai selesai)
                            </label>
                            <input
                                id="workspace-resolution-note"
                                type="text"
                                wire:model="resolutionNote"
                                placeholder="Ringkasan perbaikan atau langkah yang telah dilakukan..."
                                class="wg-input"
                            >
                        </div>

                        {{-- Action Bar --}}
                        <div class="flex flex-wrap items-center justify-between gap-2.5 pt-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if($primaryTicket->status === \App\Enums\TicketStatus::ASSIGNED)
                                    <button type="button" wire:click="startFocus({{ $primaryTicket->id }})" class="wg-btn-primary">
                                        Mulai Fokus (45m)
                                    </button>
                                @endif
                                <button type="button" wire:click="requestHelp({{ $primaryTicket->id }})" class="wg-btn-secondary">
                                    Minta Bantuan Rekan
                                </button>
                            </div>
                            <button type="button" wire:click="completeTicket({{ $primaryTicket->id }})" class="wg-btn-primary">
                                Tandai Selesai &amp; Turunkan Beban
                            </button>
                        </div>
                    </section>
                @else
                    <section class="wg-panel p-6 space-y-2">
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Tidak Ada Tugas Aktif Saat Ini
                        </h2>
                        <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            @if($isMemberUnavailable)
                                Status Anda saat ini <strong>{{ $currentAvailability->label() }}</strong>. Jev AI otomatis menahan penugasan baru hingga kondisi Anda dipulihkan ke Siap Bekerja.
                            @else
                                Kapasitas Anda berada pada kondisi sehat. Tugas baru yang sesuai keahlian akan muncul di sini saat dialokasikan oleh Jev AI.
                            @endif
                        </p>
                    </section>
                @endif

                {{-- Tugas Lain yang Sudah Dialokasikan --}}
                @if($otherTickets->isNotEmpty())
                    <section class="wg-panel p-5 space-y-3">
                        <h3 class="text-sm font-semibold" style="color: var(--wg-text-primary);">
                            Antrean Tugas Berikutnya ({{ $otherTickets->count() }})
                        </h3>
                        <div class="space-y-2">
                            @foreach($otherTickets as $item)
                                <div class="wg-inset p-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                            {{ $item->tracking_code }} · {{ $item->title }}
                                        </div>
                                        <div class="text-[11px] tabular-nums" style="color: var(--wg-text-secondary);">
                                            Bobot {{ $item->cognitive_weight }}/5
                                        </div>
                                    </div>
                                    <button type="button" wire:click="startFocus({{ $item->id }})" class="wg-btn-secondary !min-h-[34px] !py-1.5 !px-3 !text-xs shrink-0">
                                        Mulai Fokus
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- Next-Break Queue --}}
                <section class="wg-panel p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-semibold" style="color: var(--wg-text-primary);">
                                Antrean Jeda (Next-Break Queue)
                            </h3>
                            <p class="text-[12px]" style="color: var(--wg-text-secondary);">
                                Revisi ringan yang ditahan sementara selama sesi Deep Focus berlangsung.
                            </p>
                        </div>
                        @if($breakQueue->isNotEmpty() || $isDeepFocus)
                            <button type="button" wire:click="endFocusAndReleaseBreakQueue" class="wg-btn-secondary !min-h-[36px] !py-1.5 !px-3 !text-xs">
                                Akhiri Fokus &amp; Ambil Antrean Jeda
                            </button>
                        @endif
                    </div>

                    @forelse($breakQueue as $bq)
                        <div class="wg-inset p-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-[13px] font-semibold truncate" style="color: var(--wg-text-primary);">
                                    {{ $bq->tracking_code }} · {{ $bq->title }}
                                </div>
                                <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                    Revisi ringan menunggu jeda fokus selesai
                                </div>
                            </div>
                            <x-status-pill :status="$bq->status" />
                        </div>
                    @empty
                        <div class="wg-inset p-3 text-[12px]" style="color: var(--wg-text-secondary);">
                            Belum ada revisi yang ditahan di antrean jeda.
                        </div>
                    @endforelse
                </section>
            </div>

            {{-- Kolom Kanan: Proteksi & Pemulihan --}}
            <div class="space-y-5 lg:col-span-5">
                <section class="wg-panel p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Dilindungi Jev Hari Ini
                        </h2>
                        <span class="font-mono text-[12px] font-semibold tabular-nums" style="color: var(--wg-closed);">
                            {{ $savedMinutes }} menit
                        </span>
                    </div>

                    <div>
                        <div class="text-3xl font-semibold tracking-tight tabular-nums" style="color: var(--wg-closed);">
                            {{ $activeMember->protected_count }} Interupsi
                        </div>
                        <p class="mt-1 text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            @if($activeMember->protected_count > 0)
                                Estimasi {{ $savedMinutes }} menit waktu fokus terselamatkan dari interupsi rutin dan beban berlebih.
                            @else
                                Belum ada interupsi yang perlu ditahan untuk Anda hari ini.
                            @endif
                        </p>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($protectionLogs as $pLog)
                            <div class="wg-inset p-3 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[11px] font-semibold" style="color: var(--wg-text-primary);">
                                        {{ $pLog->ticket?->tracking_code ?? 'WAF' }}
                                    </span>
                                    <x-status-pill :status="$pLog->action" />
                                </div>
                                <div class="text-[13px] font-semibold" style="color: var(--wg-text-primary);">
                                    {{ $pLog->ticket?->title ?? 'Tugas ditahan' }}
                                </div>
                                <div class="text-[12px]" style="color: var(--wg-text-secondary);">
                                    {{ $pLog->reason_summary }}
                                </div>
                            </div>
                        @empty
                            <div class="wg-inset p-3 text-[12px]" style="color: var(--wg-text-secondary);">
                                Log proteksi terbaru akan muncul di sini saat Jev menahan atau mengalihkan tugas dari antrean Anda.
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- Proyeksi Cooldown & Pemulihan --}}
                <section class="wg-panel p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold" style="color: var(--wg-text-primary);">
                            Cooldown &amp; Pemulihan
                        </h2>
                        <span
                            class="rounded-md px-2.5 py-1 font-mono text-[12px] font-semibold tabular-nums"
                            style="background-color: {{ $isCooldown ? 'var(--wg-amber-bg)' : 'var(--wg-closed-bg)' }}; color: {{ $isCooldown ? 'var(--wg-amber)' : 'var(--wg-closed)' }};"
                        >
                            {{ $workspace->cooldown_minutes }} menit
                        </span>
                    </div>

                    <div class="space-y-1">
                        <div class="text-sm font-semibold" style="color: var(--wg-text-primary);">
                            {{ $isCooldown ? 'Cooldown pemulihan sedang berjalan' : "Jeda pemulihan otomatis ({$workspace->cooldown_minutes} menit)" }}
                        </div>
                        <p class="text-[13px] leading-relaxed" style="color: var(--wg-text-secondary);">
                            @if($isCooldown)
                                Pemulihan aktif hingga {{ $activeMember->cooldown_until->copy()->setTimezone($tz)->format('H:i') }} WIB untuk menjaga ketahanan kognitif.
                            @else
                                Setelah tugas berat (bobot &gt;= 4) atau penanganan luar jam kerja selesai, sistem menahan tugas baru selama {{ $workspace->cooldown_minutes }} menit.
                            @endif
                        </p>
                    </div>
                </section>
            </div>
        </div>
    @else
        <section class="wg-panel p-8 space-y-3">
            <h2 class="text-lg font-semibold" style="color: var(--wg-text-primary);">
                Akun Belum Ditautkan ke Profil Anggota
            </h2>
            <p class="text-[13px]" style="color: var(--wg-text-secondary);">
                Hubungkan akun Anda ke data anggota di Pengaturan Tim agar Focus Workspace aktif.
            </p>
            @if(auth()->user()?->role === \App\Enums\UserRole::LEAD)
                <a href="{{ route('settings') }}" wire:navigate class="wg-btn-primary">Buka Pengaturan Tim</a>
            @endif
        </section>
    @endif
</div>
