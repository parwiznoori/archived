<?php

namespace App\Services\Security;

use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LoginSecurityService
{
    public function __construct(
        private readonly SecurityAuditService $audit
    ) {
    }

    /**
     * Authenticate a user using the project's single shared guard while applying
     * the same geographic, lockout and audit policy to both Archive and System users.
     *
     * @return array{success: bool, user?: User, message?: string, code?: string}
     */
    public function attempt(Request $request, string $email, string $password, bool $remember = false): array
    {
        $email = trim($email);
        $user = User::where('email', $email)->first();
        $userType = $this->audit->userTypeFor($user, $this->audit->typeFromGuard($request->input('guard')));
        $location = $this->audit->locationFor($request);
        $context = $this->audit->buildContext($request, $user, $email, $userType, $location);

        if (! $user) {
            $this->audit->recordFailedAttempt($context, 1, 0, null, 'invalid_credentials');

            return ['success' => false, 'message' => __('auth.failed'), 'code' => 'invalid_credentials'];
        }

        $lockedResult = $this->checkLockAndActive($request, $user, $context);
        if ($lockedResult !== null) {
            return $lockedResult;
        }

        if (! Hash::check($password, $user->password)) {
            return $this->handleWrongPassword($request, $user, $context);
        }

        return $this->handleSuccessfulPassword($request, $user, $context, $remember);
    }

    private function checkLockAndActive(Request $request, User $user, array $context): ?array
    {
        $now = now();

        if ($user->locked_until && $user->locked_until->isFuture()) {
            $minutes = max(1, (int) ceil($now->diffInSeconds($user->locked_until, true) / 60));
            $this->audit->recordBlockedAccess(
                $context,
                'locked_account',
                'Login attempt while account is locked until '.$user->locked_until->toDateTimeString(),
                max(1, (int) $user->security_attempt_count)
            );

            return [
                'success' => false,
                'message' => trans('general.security_account_locked_remaining', ['minutes' => $minutes]),
                'code' => 'locked',
            ];
        }

        if ((bool) $user->security_disabled || (int) $user->active !== 1) {
            if ($user->locked_until && $user->locked_until->isPast()) {
                $user->locked_until = null;
                $user->security_attempt_count = 0;
                $user->save();
            }

            $reason = $user->security_disabled
                ? ($user->security_disabled_reason ?: 'Account disabled due to security reasons')
                : 'Account is inactive';

            $this->audit->recordBlockedAccess(
                $context,
                $user->security_disabled ? 'security_disabled_account' : 'inactive_account',
                $reason,
                max(1, (int) $user->security_attempt_count)
            );

            return [
                'success' => false,
                'message' => trans('general.security_account_inactive'),
                'code' => 'inactive',
            ];
        }

        return null;
    }

    private function handleWrongPassword(Request $request, User $user, array $context): array
    {
        return DB::transaction(function () use ($user, $context) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();

            if (! $lockedUser) {
                return ['success' => false, 'message' => __('auth.failed'), 'code' => 'invalid_credentials'];
            }

            $now = now();

            if ($lockedUser->locked_until && $lockedUser->locked_until->isFuture()) {
                $minutes = max(1, (int) ceil($now->diffInSeconds($lockedUser->locked_until, true) / 60));
                $this->audit->recordBlockedAccess(
                    $context,
                    'locked_account',
                    'Login attempt while account is locked until '.$lockedUser->locked_until->toDateTimeString(),
                    max(1, (int) $lockedUser->security_attempt_count)
                );

                return [
                    'success' => false,
                    'message' => trans('general.security_account_locked_remaining', ['minutes' => $minutes]),
                    'code' => 'locked',
                ];
            }

            if ((bool) $lockedUser->security_disabled || (int) $lockedUser->active !== 1) {
                $reason = $lockedUser->security_disabled
                    ? ($lockedUser->security_disabled_reason ?: 'Account disabled due to security reasons')
                    : 'Account is inactive';

                $this->audit->recordBlockedAccess(
                    $context,
                    $lockedUser->security_disabled ? 'security_disabled_account' : 'inactive_account',
                    $reason,
                    max(1, (int) $lockedUser->security_attempt_count)
                );

                return [
                    'success' => false,
                    'message' => trans('general.security_account_inactive'),
                    'code' => 'inactive',
                ];
            }

            // If a previous lockout has expired, reset the attempt counter but keep
            // the lockout stage so the next violation escalates one level.
            if ($lockedUser->locked_until && $lockedUser->locked_until->isPast()) {
                $lockedUser->locked_until = null;
                $lockedUser->security_attempt_count = 0;
            }

            $maxAttempts = max(1, (int) config('security.lockout.max_attempts', 5));
            $attempts = (int) $lockedUser->security_attempt_count + 1;
            $lockoutLevel = (int) $lockedUser->lockout_level;
            $blockedUntil = null;
            $failureReason = 'invalid_password';

            if ($attempts >= $maxAttempts) {
                $newLevel = $lockoutLevel + 1;
                $attempts = $maxAttempts;

                if ($newLevel >= 3) {
                    $lockoutLevel = 3;
                    $lockedUser->active = 0;
                    $lockedUser->security_disabled = true;
                    $lockedUser->security_disabled_reason = 'Account disabled after repeated failed login attempts (progressive lockout stage 3)';
                    $lockedUser->security_disabled_at = $now;
                    $lockedUser->locked_until = null;
                    $failureReason = 'account_disabled_lockout';
                } elseif ($newLevel === 2) {
                    $lockoutLevel = 2;
                    $blockedUntil = $now->copy()->addMinutes(max(1, (int) config('security.lockout.stage2_minutes', 60)));
                    $lockedUser->locked_until = $blockedUntil;
                    $failureReason = 'account_locked_stage_2';
                } else {
                    $lockoutLevel = 1;
                    $blockedUntil = $now->copy()->addMinutes(max(1, (int) config('security.lockout.stage1_minutes', 15)));
                    $lockedUser->locked_until = $blockedUntil;
                    $failureReason = 'account_locked_stage_1';
                }
            }

            $lockedUser->security_attempt_count = $attempts;
            $lockedUser->lockout_level = $lockoutLevel;
            $lockedUser->save();

            $this->audit->recordFailedAttempt(
                $context,
                $attempts,
                $lockoutLevel,
                $blockedUntil,
                $failureReason
            );

            if ($lockoutLevel === 3) {
                return [
                    'success' => false,
                    'message' => trans('general.security_account_disabled_after_attempts'),
                    'code' => 'disabled',
                ];
            }

            if ($blockedUntil) {
                $minutes = max(1, (int) ceil($now->diffInSeconds($blockedUntil, true) / 60));

                return [
                    'success' => false,
                    'message' => trans('general.security_account_locked_minutes', ['minutes' => $minutes]),
                    'code' => 'locked',
                ];
            }

            return ['success' => false, 'message' => __('auth.failed'), 'code' => 'invalid_password'];
        });
    }

    private function handleSuccessfulPassword(Request $request, User $user, array $context, bool $remember): array
    {
        $stillAllowed = DB::transaction(function () use ($user) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->first();

            if (! $lockedUser) {
                return false;
            }

            if ($lockedUser->locked_until && $lockedUser->locked_until->isFuture()) {
                return false;
            }

            if ((bool) $lockedUser->security_disabled || (int) $lockedUser->active !== 1) {
                return false;
            }

            $lockedUser->security_attempt_count = 0;
            $lockedUser->lockout_level = 0;
            $lockedUser->locked_until = null;
            $lockedUser->save();

            return true;
        });

        if (! $stillAllowed) {
            $this->audit->recordBlockedAccess(
                $context,
                'account_not_available',
                'Account changed status during authentication',
                max(1, (int) $user->security_attempt_count)
            );

            return [
                'success' => false,
                'message' => trans('general.security_account_not_available'),
                'code' => 'inactive',
            ];
        }

        $guard = Auth::guard('user');
        $guard->login($user, $remember);
        $request->session()->regenerate();

        $this->audit->recordSuccessfulLogin($context, now());

        return ['success' => true, 'user' => $user];
    }
}
