<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_access_admin_endpoints(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $this->getJson('/api/v1/admin/users', $headers)
            ->assertStatus(403);
    }

    public function test_admin_can_access_user_list(): void
    {
        ['headers' => $headers] = $this->actingAsAdmin();
        User::factory(5)->create();

        $this->getJson('/api/v1/admin/users', $headers)
            ->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    public function test_admin_can_suspend_a_user(): void
    {
        ['headers' => $headers] = $this->actingAsAdmin();
        $user = User::factory()->create(['status' => 'active']);

        $this->putJson("/api/v1/admin/users/{$user->id}/suspend", [], $headers)
            ->assertStatus(200);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'suspended']);
    }

    public function test_admin_can_reactivate_a_user(): void
    {
        ['headers' => $headers] = $this->actingAsAdmin();
        $user = User::factory()->suspended()->create();

        $this->putJson("/api/v1/admin/users/{$user->id}/reactivate", [], $headers)
            ->assertStatus(200);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'status' => 'active']);
    }

    public function test_admin_cannot_suspend_a_super_admin(): void
    {
        ['headers' => $headers] = $this->actingAsAdmin();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->putJson("/api/v1/admin/users/{$superAdmin->id}/suspend", [], $headers)
            ->assertStatus(403);
    }

    public function test_admin_can_view_dashboard_stats(): void
    {
        ['headers' => $headers] = $this->actingAsAdmin();
        User::factory(10)->create();

        $this->getJson('/api/v1/admin/dashboard', $headers)
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['users', 'personal_savings', 'group_savings']]);
    }

    public function test_super_admin_can_promote_user_to_admin(): void
    {
        ['headers' => $headers] = $this->actingAsSuperAdmin();
        $user = User::factory()->create(['role' => 'user']);

        $this->postJson('/api/v1/super-admin/admins', [
            'user_id' => $user->id,
        ], $headers)
            ->assertStatus(200);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'admin']);
    }

    public function test_super_admin_can_view_audit_logs(): void
    {
        ['headers' => $headers] = $this->actingAsSuperAdmin();

        $this->getJson('/api/v1/super-admin/audit-logs', $headers)
            ->assertStatus(200);
    }

    public function test_regular_admin_cannot_access_super_admin_endpoints(): void
    {
        ['headers' => $headers] = $this->actingAsAdmin();

        $this->getJson('/api/v1/super-admin/audit-logs', $headers)
            ->assertStatus(403);
    }
}