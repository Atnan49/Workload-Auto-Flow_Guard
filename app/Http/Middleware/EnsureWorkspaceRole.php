<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Services\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceRole
{
    public function __construct(
        private readonly WorkspaceContext $context,
    ) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $enumRoles = array_values(array_filter(array_map(
            fn (string $role): ?UserRole => UserRole::tryFrom(trim($role)),
            $roles
        )));

        if (! $this->context->canPerform(...$enumRoles)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }
}
