<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Controller: App\Http\Controllers\DemoEntryController
 * - enter(Request $request, DemoWorkspaceCloner $cloner): RedirectResponse
 *   (keluar dari auth session jika perlu atau set demo session workspace -> redirect ke /control-room)
 * - reset(Request $request, DemoWorkspaceCloner $cloner, WorkspaceContext $ctx): RedirectResponse
 *   (reset demo workspace aktif ke kondisi seed awal -> redirect kembali)
 */
