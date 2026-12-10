<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\AuthRegister
 * Sesuai 02b - Daftar & Masuk (/register & /login) di UIUXWAFGUARD.figcraft.
 */

namespace App\Livewire;

use App\Livewire\Concerns\HandlesWorkspaceAuth;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Daftar Workspace Tim — WafGuard')]
class AuthRegister extends Component
{
    use HandlesWorkspaceAuth;

    public function mount(): void
    {
        $this->redirectIfAuthenticated();
    }

    public function render(): View
    {
        return view('livewire.auth-login', [
            'primaryMode' => 'register',
        ]);
    }
}
