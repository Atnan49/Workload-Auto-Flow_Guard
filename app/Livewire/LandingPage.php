<?php

declare(strict_types=1);

/*
 * INSTRUKSI WIBI (Branch: feat/frontend-ui)
 * ---------------------------------------------------------------------------
 * Livewire Full-Page Component: App\Livewire\LandingPage
 */

namespace App\Livewire;

use App\Livewire\Concerns\ResolvesWorkspace;
use App\Models\DecisionLog;
use App\Models\Member;
use App\Models\Workspace;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('WafGuard — Lindungi Fokus Tim Tanpa Melewatkan Insiden Kritis')]
class LandingPage extends Component
{
    use ResolvesWorkspace;

    public string $selectedDemoRole = 'lead';

    public function enterDemoWorkspace(): void
    {
        Auth::logout();

        $demo = Workspace::where('is_demo', true)->first() ?? $this->resolveActiveWorkspace();
        session(['active_workspace_id' => $demo->id]);

        $targetRoute = match ($this->selectedDemoRole) {
            'cs' => 'cs-desk',
            'member' => 'workspace',
            default => 'control-room',
        };

        $this->redirectRoute($targetRoute, navigate: true);
    }

    public function render(): View
    {
        $hasTables = Schema::hasTable('workspaces')
            && Schema::hasTable('members')
            && Schema::hasTable('decision_logs');

        $showcaseWorkspace = $hasTables
            ? (Workspace::where('slug', 'nusashop')->first()
                ?? Workspace::where('is_demo', true)->first()
                ?? Workspace::first())
            : null;

        $members = ($hasTables && $showcaseWorkspace)
            ? Member::where('workspace_id', $showcaseWorkspace->id)->orderBy('id')->take(4)->get()
            : collect();

        $recentDecisions = ($hasTables && $showcaseWorkspace)
            ? DecisionLog::with(['ticket', 'targetMember'])
                ->where('workspace_id', $showcaseWorkspace->id)
                ->latest()
                ->take(2)
                ->get()
            : collect();

        $memberCount = ($hasTables && $showcaseWorkspace)
            ? Member::where('workspace_id', $showcaseWorkspace->id)->count()
            : 5;

        return view('livewire.landing-page', [
            'showcaseWorkspace' => $showcaseWorkspace,
            'members' => $members,
            'recentDecisions' => $recentDecisions,
            'memberCount' => $memberCount,
        ]);
    }
}
