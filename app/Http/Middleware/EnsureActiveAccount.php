<?php

namespace App\Http\Middleware;

use Closure;

class EnsureActiveAccount
{
    public function handle($request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->active !== null && (int) $user->active !== 1) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
