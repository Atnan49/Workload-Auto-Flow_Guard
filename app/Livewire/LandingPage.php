<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\LandingPage
 */

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('WafGuard — Lindungi Fokus Tim Tanpa Melewatkan Insiden Kritis')]
class LandingPage extends Component
{
    public function render(): View
    {
        return view('livewire.landing-page');
    }
}
