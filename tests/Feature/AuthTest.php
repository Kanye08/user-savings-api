<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_valid_data(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Ada',
            'last_name'             => 'Okonkwo',
            'email'                 => 'ada@example.com',
            'password'              => 'Secure@123',
            'password_confirmation' => 'Secure@123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => ['user', 'access_token', 'token_type', 'expires_in'],
            ])
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.user.email', 'ada@example.com');

        $this->assertDatabaseHas('users', ['email' => 'ada@example.com', 'role' => 'user']);
    }

    public function test_registration_fails_with_weak_password(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Ada',
            'last_name'             => 'Okonkwo',
            'email'                 => 'ada@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonStructure(['errors' => ['password']]);
    }

    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Ada',
            'last_name'             => 'Okonkwo',
            'email'                 => 'existing@example.com',
            'password'              => 'Secure@123',
            'password_confirmation' => 'Secure@123',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_password_is_not_returned_in_registration_response(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'first_name'            => 'Ada',
            'last_name'             => 'Okonkwo',
            'email'                 => 'ada@example.com',
            'password'              => 'Secure@123',
            'password_confirmation' => 'Secure@123',
        ]);

        $response->assertStatus(201);
        $this->assertArrayNotHasKey('password', $response->json('data.user'));
    }

    // ------------------------------------------------------------------
    // Login
    // ------------------------------------------------------------------

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email'    => 'ada@example.com',
            'password' => Hash::make('Secure@123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'ada@example.com',
            'password' => 'Secure@123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['access_token', 'token_type', 'expires_in', 'user'],
            ]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'ada@example.com',
            'password' => 'WrongPassword!1',
        ]);

        $response->assertStatus(422);
    }

    public function test_login_fails_for_suspended_user(): void
    {
        User::factory()->suspended()->create([
            'email'    => 'suspended@example.com',
            'password' => Hash::make('Secure@123'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'suspended@example.com',
            'password' => 'Secure@123',
        ]);

        $response->assertStatus(422);
    }

    public function test_account_locks_after_five_failed_attempts(): void
    {
        $user = User::factory()->create(['password' => Hash::make('Correct@123')]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email'    => $user->email,
                'password' => 'Wrong@Password1',
            ]);
        }

        $user->refresh();
        $this->assertNotNull($user->locked_until);
        $this->assertTrue($user->isLocked());
    }



    public function test_me_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertStatus(401);
    }

    public function test_authenticated_user_can_access_me_endpoint(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();

        $response = $this->getJson('/api/v1/auth/me', $headers);

        $response->assertStatus(200)
            ->assertJsonPath('data.email', $user->email);
    }

    public function test_user_can_logout(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $this->postJson('/api/v1/auth/logout', [], $headers)
            ->assertStatus(200)
            ->assertJsonPath('message', 'Logged out successfully.');
    }

    // ------------------------------------------------------------------
    // Profile Update
    // ------------------------------------------------------------------

    public function test_user_can_update_profile(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();

        $this->putJson('/api/v1/auth/profile', [
            'first_name' => 'NewFirstName',
        ], $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.first_name', 'NewFirstName');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'first_name' => 'NewFirstName']);
    }
}