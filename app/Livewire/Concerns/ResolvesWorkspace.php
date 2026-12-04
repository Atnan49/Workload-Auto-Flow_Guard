<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

trait ResolvesWorkspace
{
    protected function resolveActiveWorkspace(): Workspace
    {
        if (class_exists(WorkspaceContext::class) && method_exists(WorkspaceContext::class, 'current')) {
            return app(WorkspaceContext::class)->current();
        }

        $user = Auth::user();

        if (session()->has('active_workspace_id')) {
            $fromSession = Workspace::find(session('active_workspace_id'));
            if ($fromSession) {
                return $fromSession;
            }
        }

        if ($user) {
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

        $fallback = Workspace::where('slug', 'nusashop')->first()
            ?? Workspace::where('is_demo', true)->first()
            ?? Workspace::first();

        if (! $fallback) {
            $fallback = Workspace::create([
                'name' => 'WafGuard Workspace',
                'slug' => 'wafguard-default',
                'is_demo' => true,
                'demo_template' => false,
                'work_start' => '09:00',
                'work_end' => '18:00',
                'timezone' => 'Asia/Jakarta',
                'amber_threshold' => 65,
                'red_threshold' => 85,
                'cooldown_minutes' => 30,
                'webhook_secret' => Str::random(64),
            ]);
        }

        session(['active_workspace_id' => $fallback->id]);

        return $fallback;
    }

    protected function canPerformAction(Workspace $workspace, UserRole ...$roles): bool
    {
        if (class_exists(WorkspaceContext::class) && method_exists(WorkspaceContext::class, 'canPerform')) {
            return app(WorkspaceContext::class)->canPerform(...$roles);
        }

        if ($workspace->is_demo) {
            return true;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        if (empty($roles)) {
            return true;
        }

        return in_array($user->role, $roles, true);
    }
}
