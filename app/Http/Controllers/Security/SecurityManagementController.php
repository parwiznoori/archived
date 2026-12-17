<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\Models\FailedLoginAccess;
use App\Models\FailedLoginAttempt;
use App\Models\SuccessfulLoginAccess;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class SecurityManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:super-admin|system-developer');
        $this->middleware('permission:view-security');
    }

    public function index()
    {
        return view('security.index', [
            'title' => trans('general.security_management'),
            'description' => trans('general.security_management_description'),
        ]);
    }

    public function failedLoginAttempts(Request $request)
    {
        return $this->listResponse(
            $request,
            FailedLoginAttempt::query(),
            [
                'id', 'username', 'user_type', 'email', 'ip_address', 'country', 'city',
                'browser', 'operating_system', 'attempt_count', 'lockout_level',
                'blocked_until', 'created_at',
            ],
            'created_at',
            'failed_attempts'
        );
    }

    public function blockedAccesses(Request $request)
    {
        return $this->listResponse(
            $request,
            FailedLoginAccess::query(),
            [
                'id', 'username', 'user_type', 'email', 'ip_address', 'country', 'city',
                'browser', 'access_type', 'created_at',
            ],
            'created_at',
            'blocked_accesses'
        );
    }

    public function successfulLogins(Request $request)
    {
        return $this->listResponse(
            $request,
            SuccessfulLoginAccess::query(),
            [
                'id', 'username', 'user_type', 'email', 'ip_address', 'country', 'city',
                'browser', 'operating_system', 'device', 'login_at', 'created_at',
            ],
            'login_at',
            'successful_logins'
        );
    }

    public function statistics()
    {
        $attemptCounts = FailedLoginAttempt::query()
            ->selectRaw('user_type, COUNT(*) as total')
            ->groupBy('user_type')
            ->pluck('total', 'user_type');

        $blockedCounts = FailedLoginAccess::query()
            ->selectRaw('user_type, COUNT(*) as total')
            ->groupBy('user_type')
            ->pluck('total', 'user_type');

        $successCounts = SuccessfulLoginAccess::query()
            ->selectRaw('user_type, COUNT(*) as total')
            ->groupBy('user_type')
            ->pluck('total', 'user_type');

        $disabledCounts = User::query()
            ->where('security_disabled', true)
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        $archiveAttempts = (int) ($attemptCounts['archive'] ?? 0);
        $systemAttempts = (int) ($attemptCounts['system'] ?? 0);
        $archiveBlocked = (int) ($blockedCounts['archive'] ?? 0);
        $systemBlocked = (int) ($blockedCounts['system'] ?? 0);
        $archiveSuccess = (int) ($successCounts['archive'] ?? 0);
        $systemSuccess = (int) ($successCounts['system'] ?? 0);
        $archiveDisabled = (int) ($disabledCounts[2] ?? 0);
        $systemDisabled = (int) ($disabledCounts[1] ?? 0);

        $totalAttempts = (int) $attemptCounts->sum();
        $totalBlocked = (int) $blockedCounts->sum();
        $totalSuccess = (int) $successCounts->sum();
        $totalDisabled = (int) $disabledCounts->sum();

        return response()->json([
            'totals' => [
                'failed_login_attempts' => $totalAttempts,
                'blocked_accesses' => $totalBlocked,
                'successful_logins' => $totalSuccess,
                'security_disabled_accounts' => $totalDisabled,
            ],
            'by_type' => [
                'archive' => [
                    'failed_login_attempts' => $archiveAttempts,
                    'blocked_accesses' => $archiveBlocked,
                    'successful_logins' => $archiveSuccess,
                    'security_disabled_accounts' => $archiveDisabled,
                ],
                'system' => [
                    'failed_login_attempts' => $systemAttempts,
                    'blocked_accesses' => $systemBlocked,
                    'successful_logins' => $systemSuccess,
                    'security_disabled_accounts' => $systemDisabled,
                ],
            ],
        ]);
    }

    private function listResponse(
        Request $request,
        Builder $query,
        array $sortable,
        string $defaultSort,
        string $prefix
    ) {
        $validator = Validator::make($request->all(), [
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'search' => 'sometimes|nullable|string|max:191',
            'name' => 'sometimes|nullable|string|max:191',
            'username' => 'sometimes|nullable|string|max:191',
            'email' => 'sometimes|nullable|string|max:191',
            'ip' => 'sometimes|nullable|string|max:45',
            'user_type' => 'sometimes|nullable|in:archive,system',
            'country' => 'sometimes|nullable|string|max:100',
            'browser' => 'sometimes|nullable|string|max:100',
            'date_from' => 'sometimes|nullable|date',
            'date_to' => 'sometimes|nullable|date|after_or_equal:date_from',
            'sort_by' => 'sometimes|nullable|in:'.implode(',', $sortable),
            'sort_dir' => 'sometimes|nullable|in:asc,desc',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => trans('general.security_invalid_data'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $dateColumn = $prefix === 'successful_logins' ? 'login_at' : 'created_at';

        if (! empty($data['search'])) {
            $search = trim($data['search']);
            $query->where(function (Builder $q) use ($search) {
                $like = '%'.$search.'%';
                $q->where('username', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('ip_address', 'like', $like);
            });
        }

        $name = $data['name'] ?? ($data['username'] ?? null);
        if (! empty($name)) {
            $query->where('username', 'like', '%'.trim($name).'%');
        }

        if (! empty($data['email'])) {
            $query->where('email', 'like', '%'.trim($data['email']).'%');
        }

        if (! empty($data['ip'])) {
            $query->where('ip_address', 'like', '%'.trim($data['ip']).'%');
        }

        if (! empty($data['user_type'])) {
            $query->where('user_type', $data['user_type']);
        }

        if (! empty($data['country'])) {
            $query->where('country', 'like', '%'.trim($data['country']).'%');
        }

        if (! empty($data['browser'])) {
            $query->where('browser', 'like', '%'.trim($data['browser']).'%');
        }

        if (! empty($data['date_from'])) {
            $query->where($dateColumn, '>=', Carbon::parse($data['date_from'])->startOfDay());
        }

        if (! empty($data['date_to'])) {
            $query->where($dateColumn, '<=', Carbon::parse($data['date_to'])->endOfDay());
        }

        $sortBy = $data['sort_by'] ?? $defaultSort;
        $sortDir = strtolower($data['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDir);
        if ($sortBy !== 'id' && $prefix !== 'successful_logins') {
            $query->orderBy('id', 'desc');
        } elseif ($sortBy !== 'id') {
            $query->orderBy('id', 'desc');
        }

        $perPage = (int) ($data['per_page'] ?? 15);
        $paginator = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }
}
