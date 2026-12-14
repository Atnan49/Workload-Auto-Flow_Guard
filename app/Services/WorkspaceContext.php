<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\Workspace;
use Illuminate\Support\Facades\Auth;

class WorkspaceContext
{
    public function current(): Workspace
    {
        $user = Auth::user();
        if ($user === null) {
            abort(401, 'Silakan masuk terlebih dahulu untuk mengakses workspace.');
        }

        if (session()->has('active_workspace_id')) {
            $matched = Workspace::where('id', session('active_workspace_id'))
                ->where(function ($query) use ($user): void {
                    $query->where('owner_user_id', $user->id)
                        ->orWhereHas('members', fn ($mq) => $mq->where('user_id', $user->id));
                })
                ->first();

            if ($matched !== null) {
                return $matched;
            }
        }

        $owned = Workspace::where('owner_user_id', $user->id)->first();
        if ($owned !== null) {
            session(['active_workspace_id' => $owned->id]);

            return $owned;
        }

        $memberWorkspace = Member::where('user_id', $user->id)->first()?->workspace;
        if ($memberWorkspace !== null) {
            session(['active_workspace_id' => $memberWorkspace->id]);

            return $memberWorkspace;
        }

        abort(401, 'Workspace tidak ditemukan untuk akun ini.');
    }

    public function canPerform(UserRole ...$roles): bool
    {
        $this->current();
        $user = Auth::user();

        if ($user === null) {
            return false;
        }

        if ($roles === []) {
            return true;
        }

        return in_array($user->role, $roles, true);
    }
}
