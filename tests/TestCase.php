<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /**
     * Generate a JWT token for the given user and return auth headers.
     */
    protected function authHeaders(User $user): array
    {
        $token = JWTAuth::fromUser($user);

        return [
            'Authorization' => "Bearer {$token}",
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
        ];
    }

    /**
     * Create a regular user and return with auth headers.
     */
    protected function actingAsUser(): array
    {
        $user = User::factory()->create();
        return ['user' => $user, 'headers' => $this->authHeaders($user)];
    }

    /**
     * Create an admin user and return with auth headers.
     */
    protected function actingAsAdmin(): array
    {
        $user = User::factory()->admin()->create();
        return ['user' => $user, 'headers' => $this->authHeaders($user)];
    }

    /**
     * Create a super admin user and return with auth headers.
     */
    protected function actingAsSuperAdmin(): array
    {
        $user = User::factory()->superAdmin()->create();
        return ['user' => $user, 'headers' => $this->authHeaders($user)];
    }
}