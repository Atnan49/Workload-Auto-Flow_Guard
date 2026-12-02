<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\MemberExecutionService
 * Method wajib:
 * - startFocus(Ticket $ticket, Member $member): Ticket
 *   (ubah status -> IN_PROGRESS, isi started_at, set deep_focus_until = now + 45m, recomputeMember, log event)
 * - requestHelp(Ticket $ticket, Member $member): DecisionLog
 *   (cari peer CLOSED paling sehat yang cocok untuk bantu/ambil alih atau ESCALATE_LEAD jika semua penuh)
 * - completeTicket(Ticket $ticket, Member $member, string $note): Ticket
 *   (isi resolution_note, status -> RESOLVED, resolved_at, bersihkan deep_focus jika tidak ada tugas lain,
 *    set cooldown_until = now + workspace.cooldown_minutes jika weight >= 4 atau selesai di luar jam kerja)
 * - endFocusAndReleaseBreakQueue(Member $member): int
 *   (akhiri deep_focus_until dan pindahkan tiket queued_break milik member ke assigned)
 */
