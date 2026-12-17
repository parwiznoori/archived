<?php

namespace App\Console\Commands;

use App\Services\Security\GeoIpService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SecurityGeoDiagnose extends Command
{
    protected $signature = 'security:geoip-check {ip? : IP address to test (defaults to 127.0.0.1 to test public egress)}';

    protected $description = 'Diagnose GeoIP, CA bundle, VPN detection and recent blocked access records';

    public function handle(GeoIpService $geoIp)
    {
        $this->info('== Security / GeoIP Configuration ==');
        $this->table(['Setting', 'Value'], [
            ['APP_ENV', app()->environment()],
            ['geoip.enabled', config('security.geoip.enabled') ? 'true' : 'false'],
            ['geoip.endpoint', (string) config('security.geoip.endpoint')],
            ['geoip.fallback_endpoint', (string) config('security.geoip.fallback_endpoint')],
            ['geoip.threat_endpoint', (string) config('security.geoip.threat_endpoint')],
            ['geoip.threat_fallback_endpoint', (string) config('security.geoip.threat_fallback_endpoint')],
            ['geoip.threat_required', config('security.geoip.threat_required') ? 'true' : 'false'],
            ['geoip.fail_closed', config('security.geoip.fail_closed') ? 'true' : 'false'],
            ['geoip.allowed_countries', implode(',', (array) config('security.geoip.allowed_countries', []))],
            ['geoip.verify_local_public_ip', config('security.geoip.verify_local_public_ip') ? 'true' : 'false'],
            ['geoip.allow_local_ips', config('security.geoip.allow_local_ips') ? 'true' : 'false'],
            ['geoip.ca_bundle config', (string) config('security.geoip.ca_bundle')],
            ['php curl.cainfo', (string) ini_get('curl.cainfo')],
            ['php openssl.cafile', (string) ini_get('openssl.cafile')],
            ['force_https', config('security.force_https') ? 'true' : 'false'],
            ['session.secure', config('session.secure') ? 'true' : 'false'],
        ]);

        $target = $this->argument('ip') ?: '127.0.0.1';
        $this->info('== Lookup result for '.$target.' ==');

        $location = $geoIp->lookup($target);
        $data = $location->toArray();
        $rows = [];
        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            } elseif ($value === null) {
                $value = 'null';
            }
            $rows[] = [$key, (string) $value];
        }
        $this->table(['Field', 'Value'], $rows);

        $allowedCountries = array_map(
            static fn ($code) => strtoupper(trim((string) $code)),
            (array) config('security.geoip.allowed_countries', ['AF'])
        );
        $countryCode = strtoupper((string) ($location->countryCode ?? ''));
        $wouldBlock = null;

        if ($location->local && ! $location->localDevAllowed) {
            $wouldBlock = 'local_ip_blocked';
        } elseif (! $location->available) {
            $wouldBlock = 'geoip_unavailable';
        } elseif (! in_array($countryCode, $allowedCountries, true)) {
            $wouldBlock = 'country_blocked';
        } elseif ($location->isTor && config('security.geoip.block_tor', true)) {
            $wouldBlock = 'tor_detected';
        } elseif ($location->isVpn && config('security.geoip.block_vpn', true)) {
            $wouldBlock = 'vpn_detected';
        } elseif ($location->isProxy && config('security.geoip.block_proxy', true)) {
            $wouldBlock = 'proxy_detected';
        } elseif ($location->isHosting && config('security.geoip.block_hosting', true)) {
            $wouldBlock = 'hosting_detected';
        }

        if ($wouldBlock === null) {
            $this->info('Decision: ALLOWED');
        } else {
            $this->error('Decision: BLOCKED ('.$wouldBlock.')');
        }

        $this->info('== Latest 10 blocked access records ==');
        try {
            $records = DB::table('failed_login_accesses')
                ->orderByDesc('id')
                ->limit(10)
                ->get(['id', 'ip_address', 'country', 'country_code', 'access_type', 'block_reason', 'created_at']);

            if ($records->isEmpty()) {
                $this->line('No blocked access records.');
            } else {
                $tableRows = [];
                foreach ($records as $record) {
                    $tableRows[] = [
                        $record->id,
                        $record->ip_address,
                        $record->country,
                        $record->country_code,
                        $record->access_type,
                        mb_substr((string) $record->block_reason, 0, 80),
                        (string) $record->created_at,
                    ];
                }
                $this->table(['ID', 'IP', 'Country', 'Code', 'Access Type', 'Reason', 'Created'], $tableRows);
            }
        } catch (\Throwable $e) {
            $this->error('Could not read failed_login_accesses: '.$e->getMessage());
        }

        return 0;
    }
}
