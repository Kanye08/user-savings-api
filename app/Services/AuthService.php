<?php

namespace App\Services;

use App\Models\User;
use App\Traits\AuditLogger;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthService
{
    use AuditLogger;

    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCK_DURATION_MINUTES = 15;

    
    public function register(array $data): array
    {
        $user = User::create([
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'],
            'email'      => strtolower(trim($data['email'])),
            'phone'      => $data['phone'] ?? null,
            'password'   => $data['password'], // cast hashes automatically
            'role'       => 'user',
            'status'     => 'active',
        ]);

        $token = JWTAuth::fromUser($user);

        $this->log('user.registered', $user, null, ['email' => $user->email]);

        return [
            'user'         => $user,
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => config('jwt.ttl') * 60,
        ];
    }

   
    public function login(array $credentials, string $ip): array
    {
        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        // Account lock check
        if ($user->isLocked()) {
            throw ValidationException::withMessages([
                'email' => ['Account is temporarily locked. Please try again later.'],
            ]);
        }

        // Account status check
        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['Your account has been suspended. Contact support.'],
            ]);
        }

        // Password check
        if (! Hash::check($credentials['password'], $user->password)) {
            $this->incrementFailedAttempts($user);
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        // Successful login — reset counters
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until'          => null,
            'last_login_at'         => now(),
            'last_login_ip'         => $ip,
        ]);

        $token = JWTAuth::fromUser($user);

        $this->log('user.login', $user);

        return [
            'user'         => $user->fresh(),
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => config('jwt.ttl') * 60,
        ];
    }

    
    public function logout(): void
    {
        $user = auth()->user();
        JWTAuth::invalidate(JWTAuth::getToken());
        $this->log('user.logout', $user);
    }

    
    public function refresh(): array
    {
        $newToken = JWTAuth::refresh(JWTAuth::getToken());

        return [
            'access_token' => $newToken,
            'token_type'   => 'bearer',
            'expires_in'   => config('jwt.ttl') * 60,
        ];
    }

    
    public function me(): User
    {
        return auth()->user();
    }

    
    public function updateProfile(User $user, array $data): User
    {
        $old = $user->only(['first_name', 'last_name', 'phone', 'avatar_url']);

        $user->update(array_filter([
            'first_name' => $data['first_name'] ?? null,
            'last_name'  => $data['last_name'] ?? null,
            'phone'      => $data['phone'] ?? null,
            'avatar_url' => $data['avatar_url'] ?? null,
        ]));

        $this->log('user.profile_updated', $user, $old, $user->fresh()->only(['first_name', 'last_name', 'phone']));

        return $user->fresh();
    }

    
    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Current password is incorrect.'],
            ]);
        }

        $user->update(['password' => $newPassword]);
        $this->log('user.password_changed', $user);

        // Invalidate all existing tokens for security
        JWTAuth::invalidate(JWTAuth::getToken());
    }

    private function incrementFailedAttempts(User $user): void
    {
        $attempts = $user->failed_login_attempts + 1;
        $updates  = ['failed_login_attempts' => $attempts];

        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            $updates['locked_until'] = now()->addMinutes(self::LOCK_DURATION_MINUTES);
            Log::warning('Account locked due to too many failed attempts', ['user_id' => $user->id]);
        }

        $user->update($updates);
    }
}