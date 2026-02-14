<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Models\GroupSavings;
use App\Models\PersonalSavings;
use App\Models\User;
use App\Traits\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends BaseController
{
    use AuditLogger;

    public function listUsers(Request $request): JsonResponse
    {
        $users = User::when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->role, fn ($q) => $q->where('role', $request->role))
            ->when($request->search, fn ($q) => $q->where(function ($q2) use ($request) {
                $q2->where('email', 'ilike', '%' . $request->search . '%')
                   ->orWhere('first_name', 'ilike', '%' . $request->search . '%')
                   ->orWhere('last_name', 'ilike', '%' . $request->search . '%');
            }))
            ->orderByDesc('created_at')
            ->paginate($request->per_page ?? 20);

        return $this->paginated($users);
    }

   
    public function showUser(string $id): JsonResponse
    {
        $user = User::withTrashed()->findOrFail($id);
        $user->load(['personalSavings', 'groupSavingsCreated']);

        return $this->success($user);
    }

    
    public function suspendUser(string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->isSuperAdmin()) {
            return $this->forbidden('Cannot suspend a super admin.');
        }

        $user->update(['status' => 'suspended']);
        $this->log('admin.user_suspended', auth()->user(), null, ['target_user_id' => $id]);

        return $this->success(null, 'User suspended.');
    }

    
    public function reactivateUser(string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update(['status' => 'active', 'failed_login_attempts' => 0, 'locked_until' => null]);
        $this->log('admin.user_reactivated', auth()->user(), null, ['target_user_id' => $id]);

        return $this->success(null, 'User reactivated.');
    }

  
    public function listAllPersonalSavings(Request $request): JsonResponse
    {
        $savings = PersonalSavings::with('user:id,first_name,last_name,email')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->user_id, fn ($q) => $q->where('user_id', $request->user_id))
            ->orderByDesc('created_at')
            ->paginate($request->per_page ?? 20);

        return $this->paginated($savings);
    }

    public function listAllGroupSavings(Request $request): JsonResponse
    {
        $groups = GroupSavings::with('creator:id,first_name,last_name,email')
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->orderByDesc('created_at')
            ->paginate($request->per_page ?? 20);

        return $this->paginated($groups);
    }

    
    public function dashboard(): JsonResponse
    {
        $stats = [
            'users' => [
                'total'     => User::count(),
                'active'    => User::where('status', 'active')->count(),
                'suspended' => User::where('status', 'suspended')->count(),
                'new_today' => User::whereDate('created_at', today())->count(),
            ],
            'personal_savings' => [
                'total'     => PersonalSavings::count(),
                'active'    => PersonalSavings::where('status', 'active')->count(),
                'completed' => PersonalSavings::where('status', 'completed')->count(),
            ],
            'group_savings' => [
                'total'  => GroupSavings::count(),
                'active' => GroupSavings::where('status', 'active')->count(),
            ],
        ];

        return $this->success($stats, 'Dashboard statistics.');
    }
}