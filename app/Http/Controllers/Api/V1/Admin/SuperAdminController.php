<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Models\User;
use App\Traits\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuperAdminController extends BaseController
{
    use AuditLogger;

    
    public function promoteToAdmin(Request $request): JsonResponse
    {
        $data = $request->validate(['user_id' => ['required', 'uuid', 'exists:users,id']]);

        $user = User::findOrFail($data['user_id']);

        if ($user->isSuperAdmin()) {
            return $this->badRequest('User is already a super admin.');
        }

        $user->update(['role' => 'admin']);
        $this->log('super_admin.promoted_to_admin', auth()->user(), ['role' => $user->getOriginal('role')], ['role' => 'admin'], 'User', $user->id);

        return $this->success($user->fresh(), 'User promoted to admin.');
    }

   
    public function demoteAdmin(string $id): JsonResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return $this->badRequest('Cannot demote yourself.');
        }

        if ($user->isSuperAdmin()) {
            return $this->forbidden('Cannot demote another super admin.');
        }

        $user->update(['role' => 'user']);
        $this->log('super_admin.demoted_to_user', auth()->user(), null, ['target_user_id' => $id]);

        return $this->success(null, 'Admin demoted to user.');
    }

    
    public function hardDeleteUser(string $id): JsonResponse
    {
        $user = User::withTrashed()->findOrFail($id);

        if ($user->isAdmin()) {
            return $this->forbidden('Cannot hard delete an admin account.');
        }

        $this->log('super_admin.hard_deleted_user', auth()->user(), null, ['target_user_id' => $id, 'email' => $user->email]);

        $user->forceDelete();

        return $this->success(null, 'User permanently deleted.');
    }

    
    public function auditLogs(Request $request): JsonResponse
    {
        $logs = DB::table('audit_logs')
            ->when($request->action, fn ($q) => $q->where('action', 'like', '%' . $request->action . '%'))
            ->when($request->user_id, fn ($q) => $q->where('user_id', $request->user_id))
            ->orderByDesc('created_at')
            ->paginate($request->per_page ?? 50);

        return response()->json(['status' => 'success', 'data' => $logs]);
    }

   
    public function listAdmins(): JsonResponse
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])
            ->select('id', 'first_name', 'last_name', 'email', 'role', 'status', 'created_at')
            ->orderByDesc('created_at')
            ->paginate(20);

        return $this->paginated($admins, 'Admins retrieved.');
    }
}