<?php

use Illuminate\Support\Facades\Route;

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Daftarkan route Livewire 4 full-page di sini memakai Route::livewire(...)
 * (JANGAN edit routes/actions.php atau routes/api.php milik Atnan):
 * - Route::livewire('/', LandingPage::class)->name('home');
 * - Route::livewire('/register', AuthRegister::class)->name('register');
 * - Route::livewire('/login', AuthLogin::class)->name('login');
 * - Route::livewire('/lapor/{slug?}', CustomerPortal::class)->name('portal');
 * - Route::middleware('workspace.resolve')->group(function () {
 *       Route::livewire('/onboarding', TeamOnboarding::class)->middleware('workspace.role:lead')->name('onboarding');
 *       Route::livewire('/control-room', ControlRoom::class)->name('control-room');
 *       Route::livewire('/workspace', FocusWorkspace::class)->name('workspace');
 *       Route::livewire('/audit', AuditLog::class)->name('audit');
 *       Route::livewire('/cs-desk', CsDesk::class)->middleware('workspace.role:lead,cs')->name('cs-desk');
 *       Route::livewire('/settings', TeamSettings::class)->middleware('workspace.role:lead')->name('settings');
 *   });
 */

Route::get('/', function () {
    return view('welcome');
});

require __DIR__.'/actions.php';
