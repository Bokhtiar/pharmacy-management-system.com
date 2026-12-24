<?php

namespace App\Http\Middleware;

use App\Enums\PermissionCode;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class RequirePermission
{
    /**
     * Allow only users whose role has the permission; everyone else gets a 403.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        Gate::authorize(PermissionCode::from($permission)->value);

        return $next($request);
    }
}
