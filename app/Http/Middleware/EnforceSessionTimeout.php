<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $timeoutSeconds = max(60, ((int) config('session.idle_timeout_minutes', 5)) * 60);
            $lastActivity = $request->session()->get('auth_last_activity_at');
            $now = now()->timestamp;

            if ($lastActivity !== null && ($now - (int) $lastActivity) > $timeoutSeconds) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if (! $request->is('/') && ! $request->is('lapor') && ! $request->is('lapor/*') && ! $request->is('login') && ! $request->is('register')) {
                    return redirect()->route('login');
                }

                return $next($request);
            }

            if ($lastActivity === null || ! $this->isPassiveLivewirePoll($request)) {
                $request->session()->put('auth_last_activity_at', $now);
            }
        }

        return $next($request);
    }

    private function isPassiveLivewirePoll(Request $request): bool
    {
        if (! $request->is('livewire/update', 'livewire-*/update')) {
            return false;
        }

        $components = $request->input('components');
        if (! is_array($components) || $components === []) {
            return false;
        }

        foreach ($components as $component) {
            $updates = $component['updates'] ?? [];
            $calls = $component['calls'] ?? [];

            if (is_array($updates) && $updates !== []) {
                return false;
            }

            if (is_array($calls)) {
                foreach ($calls as $call) {
                    $method = (string) ($call['method'] ?? '');
                    if ($method !== '' && $method !== '$refresh') {
                        return false;
                    }
                }
            }
        }

        return true;
    }
}
