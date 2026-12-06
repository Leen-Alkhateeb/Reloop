<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminUserController extends AdminApiController
{
    public function index(Request $request): JsonResponse
    {
        $term = $this->searchTerm($request);
        $filters = $request->validate([
            'role' => ['sometimes', Rule::in(['all', 'user', 'technician', 'admin'])],
            'active' => ['sometimes', Rule::in(['all', '1', '0'])],
        ]);

        $users = User::query()
            ->with('profile:user_id,profile_image')
            ->when($term, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->when(isset($filters['role']) && $filters['role'] !== 'all', function ($query) use ($filters): void {
                $query->where('role', $filters['role']);
            })
            ->when(isset($filters['active']) && $filters['active'] !== 'all', function ($query) use ($filters): void {
                $query->where('is_active', $filters['active'] === '1');
            })
            ->latest()
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return $this->paginated($users, fn (User $user): array => $this->serialize($user));
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(['user', 'technician', 'admin'])]]);
        $removesActiveAdmin = $user->role === 'admin' && $user->is_active && $data['role'] !== 'admin';
        $this->preventAdminLockout($request->user(), $user, $removesActiveAdmin);

        $before = $user->role;
        $user->update(['role' => $data['role']]);
        $this->audit('user.role.changed', $user, ['before' => $before, 'after' => $data['role']]);

        return response()->json([
            'data' => $this->serialize($user->refresh()),
            'message' => __('admin.user_role_updated'),
        ]);
    }

    public function updateActive(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $isActive = $request->boolean('is_active');
        $removesActiveAdmin = ! $isActive && $user->is_active && $user->role === 'admin';
        $this->preventAdminLockout($request->user(), $user, $removesActiveAdmin);

        $before = $user->is_active;
        $user->update(['is_active' => $isActive]);
        $this->audit('user.active.changed', $user, ['before' => $before, 'after' => $isActive]);

        return response()->json([
            'data' => $this->serialize($user->refresh()),
            'message' => __('admin.account_status_updated'),
        ]);
    }

    private function preventAdminLockout(User $actor, User $subject, bool $removesActiveAdmin): void
    {
        if (! $removesActiveAdmin) {
            return;
        }

        abort_if(
            $actor->is($subject),
            409,
            __('admin.cannot_remove_own_admin_access')
        );

        $remainingAdmins = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->whereKeyNot($subject->id)
            ->count();

        abort_if($remainingAdmins === 0, 409, __('admin.last_active_admin'));
    }

    private function serialize(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'avatar_url' => $user->profile?->profile_image_url,
            'is_demo' => $user->is_demo,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }
}
