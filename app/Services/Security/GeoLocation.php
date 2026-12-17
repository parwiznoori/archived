<?php

namespace App\Services\Security;

class GeoLocation
{
    public function __construct(
        public readonly string $ip,
        public readonly ?string $country = null,
        public readonly ?string $countryCode = null,
        public readonly ?string $city = null,
        public readonly ?string $region = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
        public readonly ?string $isp = null,
        public readonly bool $isVpn = false,
        public readonly bool $isProxy = false,
        public readonly bool $isTor = false,
        public readonly bool $isHosting = false,
        public readonly bool $available = false,
        public readonly bool $local = false,
        public readonly bool $localDevAllowed = false,
        public readonly ?string $error = null,
    ) {
    }

    public function toArray(): array
    {
        return [
            'ip' => $this->ip,
            'country' => $this->country,
            'country_code' => $this->countryCode,
            'city' => $this->city,
            'region' => $this->region,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'isp' => $this->isp,
            'is_vpn' => $this->isVpn,
            'is_proxy' => $this->isProxy,
            'is_tor' => $this->isTor,
            'is_hosting' => $this->isHosting,
            'available' => $this->available,
            'local' => $this->local,
            'local_dev_allowed' => $this->localDevAllowed,
            'error' => $this->error,
        ];
    }

    public static function fromArray(string $ip, array $data): self
    {
        return new self(
            $ip,
            $data['country'] ?? null,
            $data['country_code'] ?? null,
            $data['city'] ?? null,
            $data['region'] ?? null,
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null,
            $data['isp'] ?? null,
            (bool) ($data['is_vpn'] ?? false),
            (bool) ($data['is_proxy'] ?? false),
            (bool) ($data['is_tor'] ?? false),
            (bool) ($data['is_hosting'] ?? false),
            (bool) ($data['available'] ?? false),
            (bool) ($data['local'] ?? false),
            (bool) ($data['local_dev_allowed'] ?? false),
            $data['error'] ?? null,
        );
    }
}
