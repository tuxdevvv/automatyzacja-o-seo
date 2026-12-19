<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An admin without confirmed 2FA can reach only the 2FA setup page. */
class EnsureAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->isAdmin() && ! $user->hasConfirmedTwoFactor()) {
            return redirect()->route('admin.two-factor');
        }

        return $next($request);
    }
}
