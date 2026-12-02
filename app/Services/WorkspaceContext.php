<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\WorkspaceContext
 * - current(): Workspace (resolve dari session 'active_workspace_id' atau user login / demo cloner)
 * - canPerform(UserRole ...$roles): bool
 *   (selalu true bila workspace aktif memiliki is_demo = true; jika false, cek role Auth::user())
 * - setSimulatedClock(Workspace $workspace, ?string $clock): Workspace
 */
