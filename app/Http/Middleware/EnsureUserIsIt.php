<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsIt
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isIt(), 403, 'Only the IT team can register materials in SAP.');

        return $next($request);
    }
}
