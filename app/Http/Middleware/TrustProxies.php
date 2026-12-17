<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

class TrustProxies extends Middleware
{
    /**
     * Trusted proxies are opt-in via TRUSTED_PROXIES to prevent spoofed
     * X-Forwarded-For headers from bypassing geographic restrictions.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies = [];

    protected $headers = Request::HEADER_X_FORWARDED_FOR
        | Request::HEADER_X_FORWARDED_HOST
        | Request::HEADER_X_FORWARDED_PORT
        | Request::HEADER_X_FORWARDED_PROTO;

    public function __construct()
    {
        $trusted = trim((string) config('security.trusted_proxies', env('TRUSTED_PROXIES', '')));

        if ($trusted !== '') {
            $this->proxies = $trusted === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trusted))));
        }
    }
}
