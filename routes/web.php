<?php

use App\Http\Controllers\AuthController;
use App\Livewire\AuditLog;
use App\Livewire\AuthLogin;
use App\Livewire\AuthRegister;
use App\Livewire\ControlRoom;
use App\Livewire\CsDesk;
use App\Livewire\CustomerPortal;
use App\Livewire\FocusWorkspace;
use App\Livewire\LandingPage;
use App\Livewire\TeamOnboarding;
use App\Livewire\TeamSettings;
use Illuminate\Support\Facades\Route;

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Daftarkan route Livewire 4 full-page memakai Route::livewire(...)
 * (Tanpa mengubah routes/actions.php atau routes/api.php milik Atnan).
 */

$registeredAliases = app('router')->getMiddleware();
$resolveMw = isset($registeredAliases['workspace.resolve']) ? ['workspace.resolve'] : [];
$leadRoleMw = isset($registeredAliases['workspace.role']) ? ['workspace.role:lead'] : [];
$csRoleMw = isset($registeredAliases['workspace.role']) ? ['workspace.role:lead,cs'] : [];

Route::livewire('/', LandingPage::class)->name('home');
Route::livewire('/register', AuthRegister::class)->name('register');
Route::livewire('/login', AuthLogin::class)->name('login');
Route::livewire('/lapor/{slug?}', CustomerPortal::class)->name('portal');

Route::middleware($resolveMw)->group(function () use ($leadRoleMw, $csRoleMw): void {
    Route::livewire('/onboarding', TeamOnboarding::class)->middleware($leadRoleMw)->name('onboarding');
    Route::livewire('/control-room', ControlRoom::class)->middleware($csRoleMw)->name('control-room');
    Route::livewire('/workspace', FocusWorkspace::class)->name('workspace');
    Route::livewire('/audit', AuditLog::class)->middleware($leadRoleMw)->name('audit');
    Route::livewire('/cs-desk', CsDesk::class)->middleware($csRoleMw)->name('cs-desk');
    Route::livewire('/settings', TeamSettings::class)->middleware($leadRoleMw)->name('settings');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout.post');

require __DIR__.'/actions.php';
