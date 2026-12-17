<?php

namespace App\Services\Security;

use App\Models\FailedLoginAccess;
use App\Models\FailedLoginAttempt;
use App\Models\SuccessfulLoginAccess;
use App\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SecurityAuditService
{
    public function __construct(
        private readonly GeoIpService $geoIp
    ) {
    }

    public function userTypeFor(?User $user, ?string $fallbackType = null): ?string
    {
        if ($user) {
            if ((int) $user->type === 2) {
                return 'archive';
            }

            if ((int) $user->type === 1) {
                return 'system';
            }
        }

        if (in_array($fallbackType, ['archive', 'system'], true)) {
            return $fallbackType;
        }

        return null;
    }

    public function typeFromGuard(?string $guard): ?string
    {
        return match ($guard) {
            'archive', 'archiveuser' => 'archive',
            'system' => 'system',
            default => null,
        };
    }

    public function locationFor(Request $request, ?string $ip = null): GeoLocation
    {
        $existing = $request->attributes->get('security_location');
        if ($existing instanceof GeoLocation) {
            return $existing;
        }

        $location = $this->geoIp->lookup($ip ?? $request->ip());
        $request->attributes->set('security_location', $location);

        return $location;
    }

    public function buildContext(
        Request $request,
        ?User $user = null,
        ?string $email = null,
        ?string $userType = null,
        ?GeoLocation $location = null
    ): array {
        $email = $email !== null ? trim($email) : null;

        if (! $user && $email) {
            try {
                $user = User::where('email', $email)->first();
            } catch (\Throwable $e) {
                $user = null;
            }
        }

        if ($email === null && $user) {
            $email = $user->email;
        }

        $userType = $this->userTypeFor($user, $userType);
        $location = $location ?? $this->locationFor($request);
        $device = UserAgentParser::parse($request->userAgent());

        return [
            'user_id' => $user?->id,
            'user_type' => $userType,
            'username' => $user?->name ?? ($email ?: 'Unknown'),
            'email' => $email,
            'ip_address' => $location->ip ?: $request->ip(),
            'browser' => $device['browser'],
            'browser_version' => $device['browser_version'],
            'operating_system' => $device['operating_system'],
            'device' => $device['device'],
            'country' => $location->country,
            'country_code' => $location->countryCode,
            'city' => $location->city,
            'region' => $location->region,
            'isp' => $location->isp,
            'is_vpn' => $location->isVpn,
            'is_proxy' => $location->isProxy,
            'is_tor' => $location->isTor,
            'is_hosting' => $location->isHosting,
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
        ];
    }

    public function recordFailedAttempt(
        array $context,
        int $attemptCount,
        int $lockoutLevel,
        ?CarbonInterface $blockedUntil,
        string $failureReason
    ): ?FailedLoginAttempt {
        try {
            return FailedLoginAttempt::create(array_merge($context, [
                'attempt_count' => max(1, $attemptCount),
                'lockout_level' => $lockoutLevel,
                'blocked_until' => $blockedUntil,
                'failure_reason' => $failureReason,
            ]));
        } catch (\Throwable $e) {
            Log::warning('Failed to record failed login attempt: '.$e->getMessage());

            return null;
        }
    }

    public function recordBlockedAccess(
        array $context,
        string $accessType,
        string $blockReason,
        int $attemptCount = 1
    ): ?FailedLoginAccess {
        try {
            return FailedLoginAccess::create(array_merge($context, [
                'access_type' => $accessType,
                'block_reason' => mb_substr($blockReason, 0, 255),
                'attempt_count' => max(1, $attemptCount),
            ]));
        } catch (\Throwable $e) {
            Log::warning('Failed to record blocked login access: '.$e->getMessage());

            return null;
        }
    }

    public function recordSuccessfulLogin(array $context, CarbonInterface $loginAt): ?SuccessfulLoginAccess
    {
        try {
            return SuccessfulLoginAccess::create(array_merge($context, [
                'login_at' => $loginAt,
            ]));
        } catch (\Throwable $e) {
            Log::warning('Failed to record successful login access: '.$e->getMessage());

            return null;
        }
    }
}
