<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Service: App\Services\DemoWorkspaceCloner
 * Method wajib:
 * - resolveOrCloneForSession(Session $session): Workspace
 *   (ambil workspace dari session 'active_workspace_id', atau clone baru dari
 *    demo_template=true dengan slug 'demo-<8hex>', simpan ID ke session, dan hapus
 *    demo clone non-template yang berusia > 24 jam)
 * - resetDemoWorkspace(Workspace $workspace): Workspace
 *   (hapus tiket/member/decision_logs pada clone ini dan isi ulang dari demo_template)
 */
