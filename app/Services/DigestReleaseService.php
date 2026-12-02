<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\DigestReleaseService
 * - releaseDueIfWorkHours(Workspace $workspace): int
 *   (cronless: dipanggil saat ControlRoom / FocusWorkspace dimuat/poll;
 *    jika effectiveNow masuk jam kerja dan ada tiket queued_digest/parked_circuit yang jatuh tempo,
 *    jalankan ulang CircuitBreakerEngine::routeTicket() terhadap beban siang terkini)
 * - releaseAllNow(Workspace $workspace, ?User $actor = null): int
 *   (rilis manual seluruh antrean Morning Digest oleh Team Lead)
 */
