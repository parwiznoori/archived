<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class LoginRateLimiter
{
    public function handle(Request $request, Closure $next)
    {
        $ipKey = 'login-ip:'.sha1((string) $request->ip());
        $email = strtolower(trim((string) $request->input('email', '')));
        $accountKey = 'login-account:'.sha1($email.'|'.$request->ip());

        $buckets = [
            ['key' => $ipKey, 'max' => max(1, (int) config('security.rate_limits.login_ip', 20))],
            ['key' => $accountKey, 'max' => max(1, (int) config('security.rate_limits.login_account', 10))],
        ];

        foreach ($buckets as $bucket) {
            if (RateLimiter::tooManyAttempts($bucket['key'], $bucket['max'])) {
                $retryAfter = max(1, RateLimiter::availableIn($bucket['key']));
                $headers = [
                    'Retry-After' => (string) $retryAfter,
                    'X-RateLimit-Limit' => (string) $bucket['max'],
                    'X-RateLimit-Remaining' => '0',
                    'X-RateLimit-Reset' => (string) (time() + $retryAfter),
                ];

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => trans('general.security_too_many_attempts'),
                    ], 429, $headers);
                }

                return response()
                    ->view('errors.too-many-requests', ['retryAfter' => $retryAfter], 429)
                    ->withHeaders($headers);
            }
        }

        foreach ($buckets as $bucket) {
            RateLimiter::hit($bucket['key'], 60);
        }

        $response = $next($request);

        if ($response instanceof \Symfony\Component\HttpFoundation\Response) {
            $response->headers->set('X-RateLimit-Limit', (string) $buckets[0]['max']);
            $response->headers->set(
                'X-RateLimit-Remaining',
                (string) max(0, $buckets[0]['max'] - RateLimiter::attempts($ipKey))
            );
        }

        return $response;
    }
}
