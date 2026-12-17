<?php

namespace App\Http\Middleware;

use App\Services\Security\GeoIpService;
use App\Services\Security\GeoLocation;
use App\Services\Security\SecurityAuditService;
use Closure;
use Illuminate\Http\Request;

class GeoAccessControl
{
    public function __construct(
        private readonly GeoIpService $geoIp,
        private readonly SecurityAuditService $audit
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();
        $location = $this->geoIp->lookup($ip);
        $request->attributes->set('security_location', $location);

        [$allowed, $accessType, $reason] = $this->evaluate($location);

        if ($allowed) {
            return $next($request);
        }

        $email = $request->input('email');
        $guardType = $this->audit->typeFromGuard($request->input('guard'));
        $context = $this->audit->buildContext(
            $request,
            null,
            is_string($email) ? $email : null,
            $guardType,
            $location
        );

        $this->audit->recordBlockedAccess($context, $accessType, $reason);

        $message = trans('general.access_denied_full');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()
                ->json(['message' => $message], 403)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
        }

        return response()
            ->view('errors.access-denied', ['message' => $message], 403)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * @return array{0: bool, 1: ?string, 2: ?string}
     */
    private function evaluate(GeoLocation $location): array
    {
        if ($location->local && ! $location->localDevAllowed) {
            return [
                false,
                'local_ip_blocked',
                'Blocked: local/private IP addresses are not allowed in this environment',
            ];
        }

        if (! $location->available) {
            return [
                false,
                'geoip_unavailable',
                'Blocked: geographic location could not be verified (fail-closed policy)'.($location->error ? ' ['.$location->error.']' : ''),
            ];
        }

        $allowedCountries = array_map(
            static fn ($code) => strtoupper(trim((string) $code)),
            (array) config('security.geoip.allowed_countries', ['AF'])
        );
        $countryCode = strtoupper(trim((string) ($location->countryCode ?? '')));

        if ($countryCode === '' || ! in_array($countryCode, $allowedCountries, true)) {
            return [
                false,
                'country_blocked',
                'Blocked: access from country '.($countryCode ?: 'unknown').' is not allowed',
            ];
        }

        if ($location->isTor && config('security.geoip.block_tor', true)) {
            return [false, 'tor_detected', 'Blocked: Tor exit node detected'];
        }

        if ($location->isVpn && config('security.geoip.block_vpn', true)) {
            return [false, 'vpn_detected', 'Blocked: VPN detected'];
        }

        if ($location->isProxy && config('security.geoip.block_proxy', true)) {
            return [false, 'proxy_detected', 'Blocked: Proxy detected'];
        }

        if ($location->isHosting && config('security.geoip.block_hosting', true)) {
            return [false, 'hosting_detected', 'Blocked: Hosting/datacenter IP detected'];
        }

        return [true, null, null];
    }
}
