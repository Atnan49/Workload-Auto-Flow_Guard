<?php

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Buat Livewire Full-Page Component: App\Livewire\FocusWorkspace
 * - Route: /workspace (wire:poll.2s).
 * - Saat is_demo = true tampilkan Member Switcher 1-klik (pilih Andi/Budi/Citra/Dina/Eko).
 * - Saat mode company login tampilkan member milik Auth::user().
 * - Antrean Tugas Aktif dengan aksi (panggil MemberExecutionService):
 *   startFocus($ticketId), requestHelp($ticketId), completeTicket($ticketId).
 * - Next-Break Queue (queued_break) + tombol endFocusAndReleaseBreakQueue().
 * - Protection Shield Log (daftar decision_logs di mana protected_member_id = member aktif).
 */
