<?php

namespace App\Http\Controllers\Security;

use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserSearchController extends Controller
{
    public function archive(Request $request)
    {
        return $this->search($request, 2);
    }

    public function system(Request $request)
    {
        return $this->search($request, 1);
    }

    private function search(Request $request, int $type)
    {
        $validator = Validator::make($request->all(), [
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'q' => 'sometimes|nullable|string|max:191',
            'name' => 'sometimes|nullable|string|max:191',
            'email' => 'sometimes|nullable|string|max:191',
            'ip' => 'sometimes|nullable|string|max:45',
            'active' => 'sometimes|nullable|in:0,1',
            'security_disabled' => 'sometimes|nullable|in:0,1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => trans('general.security_invalid_data'),
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $query = User::query()->where('type', $type);

        if (! empty($data['q'])) {
            $term = trim($data['q']);
            $like = '%'.$term.'%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('position', 'like', $like);
            });
        }

        if (! empty($data['name'])) {
            $query->where('name', 'like', '%'.trim($data['name']).'%');
        }

        if (! empty($data['email'])) {
            $query->where('email', 'like', '%'.trim($data['email']).'%');
        }

        if (! empty($data['ip'])) {
            $ip = trim($data['ip']);
            $query->whereIn('id', function ($sub) use ($ip) {
                $sub->select('user_id')
                    ->from('successful_login_accesses')
                    ->where('ip_address', 'like', '%'.$ip.'%');
            });
        }

        if (isset($data['active'])) {
            $query->where('active', (int) $data['active']);
        }

        if (isset($data['security_disabled'])) {
            $query->where('security_disabled', (bool) $data['security_disabled']);
        }

        $paginator = $query
            ->orderByDesc('id')
            ->paginate((int) ($data['per_page'] ?? 15))
            ->withQueryString();

        return response()->json([
            'data' => collect($paginator->items())->map(function (User $user) {
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'position' => $user->position,
                    'type' => (int) $user->type,
                    'user_type' => (int) $user->type === 2 ? 'archive' : 'system',
                    'active' => (bool) $user->active,
                    'security_disabled' => (bool) $user->security_disabled,
                    'security_disabled_reason' => $user->security_disabled_reason,
                    'security_disabled_at' => $user->security_disabled_at?->toIso8601String(),
                    'lockout_level' => (int) $user->lockout_level,
                    'locked_until' => $user->locked_until?->toIso8601String(),
                    'security_attempt_count' => (int) $user->security_attempt_count,
                ];
            }),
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
