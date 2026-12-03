<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApprover
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isApprover(), 403, 'Only approvers can review material registration forms.');

        return $next($request);
    }
}
