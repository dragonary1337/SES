<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows Admin and Staff accounts to change school records; read-only User accounts receive HTTP 403.
 */
class EnsureCanManageRecords
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canManageRecords(), 403);

        return $next($request);
    }
}
