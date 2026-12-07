<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Illuminate\Support\Facades\Auth;

trait ResolvesWorkspace
{
    protected function resolveActiveWorkspace(): Workspace
    {
        if (class_exists(WorkspaceContext::class) && method_exists(WorkspaceContext::class, 'current')) {
            return app(WorkspaceContext::class)->current();
        }

        $user = Auth::user();

        if ($user) {
            if (session()->has('active_workspace_id')) {
                $ownedOrMember = Workspace::where('id', session('active_workspace_id'))
                    ->where(function ($q) use ($user): void {
                        $q->where('owner_user_id', $user->id)
                            ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
                    })
                    ->first();

                if ($ownedOrMember) {
                    return $ownedOrMember;
                }
            }

            $owned = Workspace::where('owner_user_id', $user->id)->first();
            if ($owned) {
                session(['active_workspace_id' => $owned->id]);

                return $owned;
            }

            $memberWorkspace = Member::where('user_id', $user->id)->first()?->workspace;
            if ($memberWorkspace) {
                session(['active_workspace_id' => $memberWorkspace->id]);

                return $memberWorkspace;
            }
        }

        // Only allow unauthenticated session access when explicitly bound to an is_demo workspace (e.g., sandbox/tests).
        if (session()->has('active_workspace_id')) {
            $demoSession = Workspace::where('id', session('active_workspace_id'))
                ->where('is_demo', true)
                ->first();

            if ($demoSession) {
                return $demoSession;
            }
        }

        abort(401, 'Silakan masuk terlebih dahulu untuk mengakses workspace.');
    }

    protected function requireAuthorizedWorkspace(UserRole ...$roles): ?Workspace
    {
        $user = Auth::user();
        $hasDemoSession = session()->has('active_workspace_id')
            && Workspace::where('id', session('active_workspace_id'))->where('is_demo', true)->exists();

        if (! $user && ! $hasDemoSession) {
            $this->redirectRoute('login', navigate: true);

            return null;
        }

        $workspace = $this->resolveActiveWorkspace();

        if (! $this->canPerformAction($workspace, ...$roles)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $workspace;
    }

    protected function canPerformAction(Workspace $workspace, UserRole ...$roles): bool
    {
        if (class_exists(WorkspaceContext::class) && method_exists(WorkspaceContext::class, 'canPerform')) {
            return app(WorkspaceContext::class)->canPerform(...$roles);
        }

        $user = Auth::user();

        if ($workspace->is_demo && ! $user) {
            return true;
        }

        if (! $user) {
            return false;
        }

        if (empty($roles)) {
            return true;
        }

        return in_array($user->role, $roles, true);
    }
}
