<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Middleware: App\Http\Middleware\ResolveActiveWorkspace
 * - Pastikan session memiliki workspace aktif (dari Auth::user() company workspace
 *   atau DemoWorkspaceCloner::resolveOrCloneForSession($request->session())).
 */
