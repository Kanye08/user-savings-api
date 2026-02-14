<?php

use App\Http\Controllers\Api\V1\Admin\AdminController;
use App\Http\Controllers\Api\V1\Admin\SuperAdminController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\FriendController;
use App\Http\Controllers\Api\V1\GroupSavingsController;
use App\Http\Controllers\Api\V1\InvitationController;
use App\Http\Controllers\Api\V1\PersonalSavingsController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;


/*
|--------------------------------------------------------------------------
| API Routes — V1
|--------------------------------------------------------------------------
|
| Versioned under /api/v1 via the RouteServiceProvider prefix.
|
| Rate limiters (defined in AppServiceProvider):
|   - 'auth'   : 5 requests/minute  (login, register)
|   - 'api'    : 60 requests/minute (authenticated endpoints)
|   - 'strict' : 10 requests/minute (sensitive write endpoints)
|
*/

// -----------------------------------------------------------------------
// Auth endpoints — public, rate-limited
// -----------------------------------------------------------------------
Route::prefix('auth')->group(function () {

    Route::middleware('throttle:auth')->group(function () {
        Route::post('register', [AuthController::class, 'register'])->name('auth.register');
        Route::post('login', [AuthController::class, 'login'])->name('auth.login');
    });

    Route::middleware(['auth.jwt', 'throttle:api'])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::post('refresh', [AuthController::class, 'refresh'])->name('auth.refresh');
        Route::get('me', [AuthController::class, 'me'])->name('auth.me');
        Route::put('profile', [AuthController::class, 'updateProfile'])->name('auth.profile');
        Route::put('change-password', [AuthController::class, 'changePassword'])
            ->middleware('throttle:strict')
            ->name('auth.change-password');
    });
});

// -----------------------------------------------------------------------
// Authenticated user endpoints
// -----------------------------------------------------------------------
Route::middleware(['auth.jwt', 'throttle:api'])->group(function () {

    // Personal Savings
    Route::prefix('savings/personal')->name('savings.personal.')->group(function () {
        Route::get('/', [PersonalSavingsController::class, 'index'])->name('index');
        Route::post('/', [PersonalSavingsController::class, 'store'])->name('store');
        Route::get('{id}', [PersonalSavingsController::class, 'show'])->name('show');
        Route::put('{id}', [PersonalSavingsController::class, 'update'])->name('update');
        Route::delete('{id}', [PersonalSavingsController::class, 'destroy'])->name('destroy');
        Route::post('{id}/deposit', [PersonalSavingsController::class, 'deposit'])
            ->middleware('throttle:strict')
            ->name('deposit');
    });

    // Group Savings
    Route::prefix('savings/groups')->name('savings.groups.')->group(function () {
        Route::get('/', [GroupSavingsController::class, 'index'])->name('index');
        Route::post('/', [GroupSavingsController::class, 'store'])->name('store');
        Route::get('mine', [GroupSavingsController::class, 'mine'])->name('mine');
        Route::get('memberships', [GroupSavingsController::class, 'memberships'])->name('memberships');
        Route::get('{id}', [GroupSavingsController::class, 'show'])->name('show');
        Route::put('{id}', [GroupSavingsController::class, 'update'])->name('update');
        Route::delete('{id}', [GroupSavingsController::class, 'destroy'])->name('destroy');
        Route::post('{id}/contribute', [GroupSavingsController::class, 'contribute'])
            ->middleware('throttle:strict')
            ->name('contribute');
        Route::delete('{id}/members/{memberId}', [GroupSavingsController::class, 'removeMember'])
            ->name('remove-member');

        // Invitations for a specific group
        Route::post('{groupId}/invitations', [InvitationController::class, 'send'])->name('invitations.send');
    });

    // Invitations (user-centric)
    Route::prefix('invitations')->name('invitations.')->group(function () {
        Route::get('/', [InvitationController::class, 'index'])->name('index');
        Route::post('{token}/respond', [InvitationController::class, 'respond'])->name('respond');
        Route::delete('{id}', [InvitationController::class, 'cancel'])->name('cancel');
    });

    // Friends
    Route::prefix('friends')->name('friends.')->group(function () {
        Route::get('/', [FriendController::class, 'index'])->name('index');
        Route::get('pending', [FriendController::class, 'pending'])->name('pending');
        Route::post('request', [FriendController::class, 'sendRequest'])
            ->middleware('throttle:strict')
            ->name('request');
        Route::put('{friendshipId}/respond', [FriendController::class, 'respond'])->name('respond');
        Route::delete('{friendId}', [FriendController::class, 'destroy'])->name('destroy');
    });
});

// -----------------------------------------------------------------------
// Admin endpoints — requires admin or super_admin role
// -----------------------------------------------------------------------
Route::middleware(['auth.jwt', 'throttle:api', 'role:admin,super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [AdminController::class, 'listUsers'])->name('index');
            Route::get('{id}', [AdminController::class, 'showUser'])->name('show');
            Route::put('{id}/suspend', [AdminController::class, 'suspendUser'])->name('suspend');
            Route::put('{id}/reactivate', [AdminController::class, 'reactivateUser'])->name('reactivate');
        });

        Route::prefix('savings')->name('savings.')->group(function () {
            Route::get('personal', [AdminController::class, 'listAllPersonalSavings'])->name('personal');
            Route::get('groups', [AdminController::class, 'listAllGroupSavings'])->name('groups');
        });
    });

// -----------------------------------------------------------------------
// Super Admin endpoints — requires super_admin role only
// -----------------------------------------------------------------------
Route::middleware(['auth.jwt', 'throttle:api', 'role:super_admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function () {
        Route::get('admins', [SuperAdminController::class, 'listAdmins'])->name('admins.index');
        Route::post('admins', [SuperAdminController::class, 'promoteToAdmin'])->name('admins.promote');
        Route::delete('admins/{id}', [SuperAdminController::class, 'demoteAdmin'])->name('admins.demote');
        Route::delete('users/{id}', [SuperAdminController::class, 'hardDeleteUser'])->name('users.delete');
        Route::get('audit-logs', [SuperAdminController::class, 'auditLogs'])->name('audit-logs');
    });
