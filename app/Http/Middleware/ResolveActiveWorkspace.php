<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Workspace;
use App\Services\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveWorkspace
{
    public function __construct(
        private readonly WorkspaceContext $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $hasDemoSession = $request->session()->has('active_workspace_id')
            && Workspace::where('id', $request->session()->get('active_workspace_id'))
                ->where('is_demo', true)
                ->exists();

        if (! Auth::check() && ! $hasDemoSession) {
            return redirect()->route('login');
        }

        $this->context->current();

        return $next($request);
    }
}
