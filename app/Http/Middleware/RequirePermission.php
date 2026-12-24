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
     * Allow users whose role has at least one of the permissions; everyone else gets a 403.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $codes = array_map(fn (string $permission): string => PermissionCode::from($permission)->value, $permissions);

        abort_unless(Gate::any($codes), Response::HTTP_FORBIDDEN);

        return $next($request);
    }
}
