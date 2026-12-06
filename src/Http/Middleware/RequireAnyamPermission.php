<?php

namespace Anyam\Sdk\Http\Middleware;

use Anyam\Sdk\AnyamManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAnyamPermission
{
    public function __construct(
        private readonly AnyamManager $anyam,
    ) {}

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $this->anyam->hasPermission($permission)) {
            abort(403, "Missing required Anyam permission: {$permission}");
        }

        return $next($request);
    }
}
