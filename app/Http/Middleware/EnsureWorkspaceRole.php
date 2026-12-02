<?php

/*
 * INSTRUKSI ATNAN (Branch: feat/backend-engine)
 * ---------------------------------------------------------------------------
 * Buat Middleware: App\Http\Middleware\EnsureWorkspaceRole
 * - Alias 'workspace.role' di bootstrap/app.php.
 * - Jika workspace aktif adalah is_demo = true -> izinkan (sandbox juri bebas login).
 * - Jika is_demo = false -> pastikan Auth::check() dan role user masuk daftar role diizinkan;
 *   jika belum login arahkan ke /login, jika role tidak cocok kembalikan abort(403).
 */
