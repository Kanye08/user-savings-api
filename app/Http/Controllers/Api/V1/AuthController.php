<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseController
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());
        return $this->created($result, 'Registration successful.');
    }

   
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login($request->validated(), $request->ip());
            return $this->success($result, 'Login successful.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors(), 'Invalid credentials.');
        }
    }

   
    public function logout(): JsonResponse
    {
        $this->authService->logout();
        return $this->success(null, 'Logged out successfully.');
    }

    
    public function refresh(): JsonResponse
    {
        $result = $this->authService->refresh();
        return $this->success($result, 'Token refreshed.');
    }

    
    public function me(): JsonResponse
    {
        return $this->success($this->authService->me());
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'min:2', 'max:100'],
            'last_name'  => ['sometimes', 'string', 'min:2', 'max:100'],
            'phone'      => ['sometimes', 'nullable', 'string', 'min:7', 'max:20'],
            'avatar_url' => ['sometimes', 'nullable', 'url', 'max:500'],
        ]);

        $user = $this->authService->updateProfile(auth()->user(), $data);
        return $this->success($user, 'Profile updated.');
    }

    
    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', 'min:8', 'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]+$/'],
        ]);

        try {
            $this->authService->changePassword(auth()->user(), $data['current_password'], $data['new_password']);
            return $this->success(null, 'Password changed. Please log in again.');
        } catch (ValidationException $e) {
            return $this->validationError($e->errors());
        }
    }
}