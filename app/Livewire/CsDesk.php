<?php

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Buat Livewire Full-Page Component: App\Livewire\CsDesk
 * - Route: /cs-desk (RBAC: demo atau role lead/cs).
 * - Form cepat "Catat Laporan Kanal CS" (status CS_TRIAGE).
 * - Daftar antrean CS_TRIAGE dengan 2 tombol:
 *   1) resolveTierOne($ticketId) -> ubah status CS_RESOLVED + catat event.
 *   2) escalateToWafGuard($ticketId) -> simpan cs_notes lalu panggil CircuitBreakerEngine::routeTicket().
 * - Tab/panel daftar tiket terbaru dari /lapor agar CS bisa memantau status pelacakan.
 */
