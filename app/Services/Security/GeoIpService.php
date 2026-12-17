<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeoIpService
{
    public function lookup(?string $ip): GeoLocation
    {
        $ip = trim((string) $ip);

        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return new GeoLocation($ip, available: false, error: 'invalid_ip');
        }

        if ($this->isLocalIp($ip)) {
            return $this->handleLocalIp($ip);
        }

        if (! config('security.geoip.enabled', true)) {
            return new GeoLocation($ip, available: false, error: 'geoip_disabled');
        }

        $cacheKey = 'security:geoip:'.hash('sha256', $ip);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return GeoLocation::fromArray($ip, $cached);
        }

        $location = $this->resolveFromProviders($ip);

        $ttl = $location->available
            ? (int) config('security.geoip.cache_ttl', 86400)
            : (int) config('security.geoip.failure_cache_ttl', 60);

        if ($ttl > 0) {
            try {
                Cache::put($cacheKey, $location->toArray(), $ttl);
            } catch (\Throwable $e) {
                Log::warning('GeoIP cache write failed: '.$e->getMessage());
            }
        }

        return $location;
    }

    public function isLocalIp(string $ip): bool
    {
        if ($ip === '::1' || $ip === '127.0.0.1') {
            return true;
        }

        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }

    private function handleLocalIp(string $ip): GeoLocation
    {
        $allowLocal = (bool) config('security.geoip.allow_local_ips', false);
        $allowedEnvironments = (array) config('security.geoip.local_allowed_environments', ['local', 'testing']);
        $environmentAllowed = in_array(app()->environment(), $allowedEnvironments, true);

        if (! $allowLocal || ! $environmentAllowed) {
            return new GeoLocation(
                ip: $ip,
                available: false,
                local: true,
                localDevAllowed: false,
                error: 'local_ip_not_allowed',
            );
        }

        if (config('security.geoip.verify_local_public_ip', true)) {
            $publicIp = $this->resolvePublicEgressIp();

            if ($publicIp === null || $this->isLocalIp($publicIp)) {
                return new GeoLocation(
                    ip: $ip,
                    available: false,
                    local: true,
                    localDevAllowed: true,
                    error: 'public_egress_ip_unavailable',
                );
            }

            $publicLocation = $this->lookup($publicIp);

            return new GeoLocation(
                ip: $ip,
                country: $publicLocation->country,
                countryCode: $publicLocation->countryCode,
                city: $publicLocation->city,
                region: $publicLocation->region,
                latitude: $publicLocation->latitude,
                longitude: $publicLocation->longitude,
                isp: $publicLocation->isp,
                isVpn: $publicLocation->isVpn,
                isProxy: $publicLocation->isProxy,
                isTor: $publicLocation->isTor,
                isHosting: $publicLocation->isHosting,
                available: $publicLocation->available,
                local: true,
                localDevAllowed: true,
                error: $publicLocation->error,
            );
        }

        // Explicit local-development bypass (e.g. offline local development / tests).
        return new GeoLocation(
            ip: $ip,
            country: 'Local',
            countryCode: 'AF',
            city: 'Localhost',
            region: 'Local Network',
            isp: 'Local',
            available: true,
            local: true,
            localDevAllowed: true,
        );
    }

    private function resolvePublicEgressIp(): ?string
    {
        $cacheKey = 'security:local:egress:ip';
        $ttl = (int) config('security.geoip.local_verification_cache_ttl', 10);

        if ($ttl > 0) {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && filter_var($cached, FILTER_VALIDATE_IP) !== false) {
                return $cached;
            }
        }

        $data = $this->fetchJson(
            (string) config('security.geoip.public_ip_endpoint', 'https://api.ipify.org?format=json'),
            ''
        );

        if ($data === null) {
            return null;
        }

        $ip = $data['ip'] ?? $data['query'] ?? $data['IPv4'] ?? null;

        if (! is_string($ip) || filter_var(trim($ip), FILTER_VALIDATE_IP) === false) {
            return null;
        }

        $ip = trim($ip);

        if ($ttl > 0) {
            try {
                Cache::put($cacheKey, $ip, $ttl);
            } catch (\Throwable $e) {
                Log::warning('Local egress IP cache write failed: '.$e->getMessage());
            }
        }

        return $ip;
    }

    private function resolveFromProviders(string $ip): GeoLocation
    {
        $primary = $this->fetchJson((string) config('security.geoip.endpoint'), $ip);
        $parsed = $primary !== null ? $this->parseGeoData($primary) : [];

        if (empty($parsed['country_code'])) {
            $fallback = $this->fetchJson((string) config('security.geoip.fallback_endpoint'), $ip);
            if ($fallback !== null) {
                $parsed = $this->mergeParsed($parsed, $this->parseGeoData($fallback));
            }
        }

        if ($primary === null && empty($parsed['country_code'])) {
            return new GeoLocation($ip, available: false, error: 'geoip_unavailable');
        }

        if (empty($parsed['country_code'])) {
            return new GeoLocation($ip, available: false, error: 'country_not_resolved');
        }

        if (config('security.geoip.threat_enabled', true)) {
            $threat = $this->fetchJson((string) config('security.geoip.threat_endpoint'), $ip);

            if ($threat === null) {
                $threat = $this->fetchJson((string) config('security.geoip.threat_fallback_endpoint'), $ip);
            }

            if ($threat === null) {
                if (config('security.geoip.threat_required', true)) {
                    return new GeoLocation(
                        $ip,
                        country: $parsed['country'] ?? null,
                        countryCode: $parsed['country_code'] ?? null,
                        city: $parsed['city'] ?? null,
                        region: $parsed['region'] ?? null,
                        latitude: $parsed['latitude'] ?? null,
                        longitude: $parsed['longitude'] ?? null,
                        isp: $parsed['isp'] ?? null,
                        available: false,
                        error: 'threat_intelligence_unavailable',
                    );
                }
            } else {
                $threatParsed = $this->parseGeoData($threat);
                $threatFlags = $this->parseThreatData($threat, $ip);

                foreach (['is_vpn', 'is_proxy', 'is_tor', 'is_hosting'] as $flag) {
                    $threatParsed[$flag] = (bool) (($threatParsed[$flag] ?? false) || ($threatFlags[$flag] ?? false));
                }

                $parsed = $this->mergeParsed($parsed, $threatParsed);
            }
        }

        return new GeoLocation(
            ip: $ip,
            country: $parsed['country'] ?? null,
            countryCode: strtoupper((string) ($parsed['country_code'] ?? '')),
            city: $parsed['city'] ?? null,
            region: $parsed['region'] ?? null,
            latitude: $parsed['latitude'] ?? null,
            longitude: $parsed['longitude'] ?? null,
            isp: $parsed['isp'] ?? null,
            isVpn: (bool) ($parsed['is_vpn'] ?? false),
            isProxy: (bool) ($parsed['is_proxy'] ?? false),
            isTor: (bool) ($parsed['is_tor'] ?? false),
            isHosting: (bool) ($parsed['is_hosting'] ?? false),
            available: true,
        );
    }

    private function fetchJson(string $template, string $ip): ?array
    {
        if ($template === '') {
            return null;
        }

        $url = str_replace('{ip}', rawurlencode($ip), $template);
        $apiKey = (string) config('security.geoip.api_key', '');
        if (str_contains($url, '{key}')) {
            $url = str_replace('{key}', rawurlencode($apiKey), $url);
        }

        try {
            $request = Http::timeout(max(1, (int) config('security.geoip.timeout', 4)))
                ->acceptJson()
                ->withHeaders(['User-Agent' => 'GovernmentArchive-Security/1.0']);

            $caBundle = $this->resolveCaBundle();
            if ($caBundle !== null) {
                $request = $request->withOptions(['verify' => $caBundle]);
            }

            $response = $request->get($url);

            if (! $response->successful()) {
                return null;
            }

            $json = $response->json();

            if (! is_array($json)) {
                return null;
            }

            if (($json['status'] ?? null) === 'fail'
                || ($json['status'] ?? null) === 'error'
                || ($json['success'] ?? null) === false) {
                return null;
            }

            return $json;
        } catch (\Throwable $e) {
            Log::warning('GeoIP provider request failed: '.$e->getMessage());

            return null;
        }
    }

    private function resolveCaBundle(): ?string
    {
        $candidates = [
            trim((string) config('security.geoip.ca_bundle', '')),
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
            'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
            '/etc/ssl/cert.pem',
        ];

        foreach ($candidates as $path) {
            $path = trim((string) $path);
            if ($path !== '' && is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    private function parseThreatData(array $data, string $ip): array
    {
        $flags = ['is_vpn' => false, 'is_proxy' => false, 'is_tor' => false, 'is_hosting' => false];

        // proxycheck.io fallback response
        if (($data['status'] ?? null) === 'ok') {
            $entry = $data[$ip] ?? null;

            if (! is_array($entry)) {
                foreach ($data as $key => $value) {
                    if ($key === 'status' || ! is_array($value)) {
                        continue;
                    }
                    if (array_key_exists('proxy', $value) || array_key_exists('type', $value)) {
                        $entry = $value;
                        break;
                    }
                }
            }

            if (is_array($entry)) {
                $proxy = filter_var($entry['proxy'] ?? false, FILTER_VALIDATE_BOOLEAN);
                $type = strtolower((string) ($entry['type'] ?? ''));

                if ($proxy) {
                    $flags['is_proxy'] = true;
                }
                if (str_contains($type, 'vpn')) {
                    $flags['is_vpn'] = true;
                }
                if (str_contains($type, 'tor')) {
                    $flags['is_tor'] = true;
                }
                if (str_contains($type, 'hosting') || str_contains($type, 'datacenter')) {
                    $flags['is_hosting'] = true;
                }
            }
        }

        return $flags;
    }

    private function parseGeoData(array $data): array
    {
        if (($data['success'] ?? null) === false || (($data['status'] ?? null) === 'fail')) {
            return [];
        }

        $location = is_array($data['location'] ?? null) ? $data['location'] : [];
        $connection = is_array($data['connection'] ?? null) ? $data['connection'] : [];
        $privacy = is_array($data['privacy'] ?? null) ? $data['privacy'] : [];
        $security = is_array($data['security'] ?? null) ? $data['security'] : [];

        $countryCode = $data['country_code']
            ?? $data['countryCode']
            ?? $location['country_code']
            ?? $location['countryCode']
            ?? null;

        $country = $data['country']
            ?? $data['country_name']
            ?? $location['country']
            ?? null;

        $city = $data['city']
            ?? $location['city']
            ?? null;

        $region = $data['region']
            ?? $data['regionName']
            ?? $location['region']
            ?? $location['regionName']
            ?? $location['subdivision']
            ?? null;

        $latitude = $data['latitude']
            ?? $data['lat']
            ?? $location['latitude']
            ?? $location['lat']
            ?? null;

        $longitude = $data['longitude']
            ?? $data['lon']
            ?? $location['longitude']
            ?? $location['lon']
            ?? null;

        $isp = $connection['isp']
            ?? $connection['org']
            ?? $data['isp']
            ?? $data['org']
            ?? $location['isp']
            ?? null;

        $ispLower = strtolower((string) ($isp ?? ''));
        $hostnameLower = strtolower((string) ($data['hostname'] ?? ''));
        $identity = $ispLower.' '.$hostnameLower;

        $isVpn = $this->flag($data, $privacy, $security, ['vpn', 'is_vpn'])
            || $this->containsAny($identity, [
                'vpn', 'nordvpn', 'expressvpn', 'surfshark', 'protonvpn', 'private internet',
                'mullvad', 'openvpn', 'wireguard', 'ipvanish', 'cyberghost', 'hotspot shield',
                'windscribe', 'tunnelbear', 'purevpn', 'vyprvpn', 'tailscale', 'zerotier',
            ]);

        $isTor = $this->flag($data, $privacy, $security, ['tor', 'is_tor'])
            || $this->containsAny($identity, ['tor exit', 'tor-exit', 'torservers', 'tor relay', 'tor-relay']);

        $isProxy = $this->flag($data, $privacy, $security, ['proxy', 'is_proxy'])
            || $this->containsAny($identity, ['proxy', 'socks']);

        $isHosting = $this->flag($data, $privacy, $security, ['hosting', 'is_hosting', 'datacenter', 'is_datacenter'])
            || $this->containsAny($identity, [
                'amazon', 'aws', 'google cloud', 'microsoft azure', 'azure', 'digitalocean',
                'linode', 'vultr', 'ovh', 'hetzner', 'contabo', 'leaseweb', 'm247', 'choopa',
                'quadranet', 'datacenter', 'data center', 'hosting', 'vps', 'colocation',
                'oracle cloud', 'alibaba cloud', 'tencent cloud', 'server',
            ]);

        return [
            'country' => is_string($country) ? $country : null,
            'country_code' => is_string($countryCode) ? $countryCode : null,
            'city' => is_string($city) ? $city : null,
            'region' => is_string($region) ? $region : null,
            'latitude' => is_numeric($latitude) ? (float) $latitude : null,
            'longitude' => is_numeric($longitude) ? (float) $longitude : null,
            'isp' => is_string($isp) ? $isp : null,
            'is_vpn' => $isVpn,
            'is_proxy' => $isProxy,
            'is_tor' => $isTor,
            'is_hosting' => $isHosting,
        ];
    }

    private function containsAny(string $haystack, array $needles): bool
    {
        if ($haystack === '') {
            return false;
        }

        foreach ($needles as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function flag(array $data, array $privacy, array $security, array $keys): bool
    {
        foreach ([$data, $privacy, $security] as $source) {
            foreach ($keys as $key) {
                if (array_key_exists($key, $source) && filter_var($source[$key], FILTER_VALIDATE_BOOLEAN)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function mergeParsed(array $primary, array $secondary): array
    {
        foreach ($primary as $key => $value) {
            if ($value === null || $value === '' || $value === false) {
                if (array_key_exists($key, $secondary) && $secondary[$key] !== null && $secondary[$key] !== '') {
                    $primary[$key] = $secondary[$key];
                }
            }
        }

        foreach (['is_vpn', 'is_proxy', 'is_tor', 'is_hosting'] as $flag) {
            $primary[$flag] = (bool) (($primary[$flag] ?? false) || ($secondary[$flag] ?? false));
        }

        return $primary;
    }
}
