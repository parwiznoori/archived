<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Spatie\Activitylog\Models\Activity;

class SecurityAccountController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:super-admin|system-developer');
    }

    public function enable(Request $request, $user)
    {
        $target = $user instanceof User ? $user : User::findOrFail($user);
        $errors = $this->enableUsers([$target->id], $target->id);

        if ($errors !== null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $errors], 422);
            }

            return back()->withErrors(['security' => $errors]);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => trans('general.security_account_enabled_success'), 'user' => $target->fresh()]);
        }

        return back()->with('success', trans('general.security_account_enabled_success'));
    }

    public function enableBulk(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer|exists:users,id',
            'user_type' => 'sometimes|nullable|in:archive,system',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => trans('general.security_invalid_data'), 'errors' => $validator->errors()], 422);
            }

            return back()->withErrors($validator);
        }

        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));
        $userType = $request->input('user_type');
        $typeId = $userType === 'archive' ? 2 : ($userType === 'system' ? 1 : null);

        $query = User::whereIn('id', $ids);
        if ($typeId !== null) {
            $query->where('type', $typeId);
        }
        $targetIds = $query->pluck('id')->all();

        if (empty($targetIds)) {
            $message = trans('general.security_no_matching_users');
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['security' => $message]);
        }

        $error = $this->enableUsers($targetIds, null);
        if ($error !== null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $error], 500);
            }

            return back()->withErrors(['security' => $error]);
        }

        $enabledCount = count($targetIds);

        $successMessage = trans('general.security_accounts_enabled_bulk_success', ['count' => $enabledCount]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $successMessage, 'count' => $enabledCount]);
        }

        return back()->with('success', $successMessage);
    }

    private function enableUsers(array $ids, ?int $singleTargetId): ?string
    {
        try {
            DB::transaction(function () use ($ids) {
                $users = User::whereIn('id', $ids)->lockForUpdate()->get();

                foreach ($users as $user) {
                    $before = [
                        'active' => (int) $user->active,
                        'security_disabled' => (bool) $user->security_disabled,
                        'lockout_level' => (int) $user->lockout_level,
                        'locked_until' => $user->locked_until?->toDateTimeString(),
                        'security_disabled_reason' => $user->security_disabled_reason,
                    ];

                    $user->active = 1;
                    $user->security_disabled = false;
                    $user->security_disabled_reason = null;
                    $user->security_disabled_at = null;
                    $user->lockout_level = 0;
                    $user->security_attempt_count = 0;
                    $user->locked_until = null;
                    $user->save();

                    $this->logAccountEnabled($user, $before);
                }
            });

            return null;
        } catch (\Throwable $e) {
            return trans('general.security_enable_failed', ['message' => $e->getMessage()]);
        }
    }

    private function logAccountEnabled(User $user, array $before): void
    {
        try {
            if (! class_exists(Activity::class)) {
                return;
            }

            activity('security')
                ->performedOn($user)
                ->causedBy(auth()->id())
                ->event('security_account_enabled')
                ->withProperties([
                    'event' => 'security_account_enabled',
                    'user_id' => $user->id,
                    'user_type' => (int) $user->type === 2 ? 'archive' : 'system',
                    'before' => $before,
                    'after' => [
                        'active' => 1,
                        'security_disabled' => false,
                        'lockout_level' => 0,
                    ],
                ])
                ->log('security_account_enabled');
        } catch (\Throwable $e) {
            // Audit logging must not block the administrative action.
            \Log::warning('Security account audit log failed: '.$e->getMessage());
        }
    }
}
