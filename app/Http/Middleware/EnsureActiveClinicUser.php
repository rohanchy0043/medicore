<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveClinicUser
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_active && $request->user()?->role && ! $request->user()->hasRole('pending'), 403, 'This staff account is inactive or awaiting approval.');
        return $next($request);
    }
}
