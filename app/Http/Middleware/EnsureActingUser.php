<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guarantees that every request runs as a selected SES account without a login form.
 *
 * When no account is selected yet, or the selected account was deactivated or deleted,
 * the least-privileged active account (a read-only User, then Staff, then Admin) is selected.
 */
class EnsureActingUser
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $currentUser = $request->user();

        if ($currentUser instanceof User && $currentUser->isActive()) {
            return $next($request);
        }

        if ($currentUser !== null) {
            Auth::guard('web')->logout();
        }

        $defaultUser = User::query()
            ->switchable()
            ->orderByRaw("CASE role WHEN 'User' THEN 0 WHEN 'Staff' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->first();

        if ($defaultUser !== null) {
            Auth::guard('web')->login($defaultUser);
        }

        return $next($request);
    }
}
