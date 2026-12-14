<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Member;
use App\Models\User;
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

    public static function homeRouteFor(?User $user): string
    {
        return match ($user?->role) {
            UserRole::CS => 'cs-desk',
            UserRole::MEMBER => 'workspace',
            default => 'control-room',
        };
    }

    public static function canAccessPath(?User $user, string $path): bool
    {
        if ($user === null) {
            return false;
        }

        $normalized = '/'.trim($path, '/');
        if (preg_match('#^/lapor(?:/[A-Za-z0-9\-]+)?$#', $normalized) === 1) {
            return true;
        }

        return match ($user->role) {
            UserRole::LEAD => in_array($normalized, [
                '/control-room',
                '/cs-desk',
                '/workspace',
                '/audit',
                '/settings',
                '/onboarding',
            ], true),
            UserRole::CS => in_array($normalized, [
                '/cs-desk',
                '/workspace',
                '/control-room',
            ], true),
            UserRole::MEMBER => $normalized === '/workspace',
            default => false,
        };
    }

    public static function resolvePostLoginUrl(?User $user, ?string $intendedUrl): string
    {
        $fallback = route(self::homeRouteFor($user));
        if ($user === null || $intendedUrl === null || trim($intendedUrl) === '' || str_contains($intendedUrl, '\\')) {
            return $fallback;
        }

        $parts = parse_url($intendedUrl);
        if (! is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return $fallback;
        }

        if (isset($parts['scheme']) || isset($parts['host'])) {
            $appParts = parse_url(url('/'));
            $sameOrigin = isset($parts['scheme'], $parts['host'])
                && in_array(strtolower($parts['scheme']), ['http', 'https'], true)
                && strcasecmp($parts['host'], (string) ($appParts['host'] ?? '')) === 0
                && ($parts['port'] ?? null) === ($appParts['port'] ?? null);
            if (! $sameOrigin) {
                return $fallback;
            }
        } elseif (! str_starts_with($intendedUrl, '/') || str_starts_with($intendedUrl, '//')) {
            return $fallback;
        }

        $normalizedPath = '/'.trim((string) ($parts['path'] ?? ''), '/');
        if (! self::canAccessPath($user, $normalizedPath)) {
            return $fallback;
        }

        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

        return url($normalizedPath).$query;
    }
}
