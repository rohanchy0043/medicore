<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && collect($permissions)->contains(fn (string $permission): bool => $user->canAccess($permission)), 403, 'You do not have permission to access this section.');

        return $next($request);
    }
}
