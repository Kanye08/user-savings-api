<?php

namespace Tests\Feature;

use App\Models\PersonalSavings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalSavingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_savings(): void
    {
        $this->getJson('/api/v1/savings/personal')
            ->assertStatus(401);
    }

    public function test_user_can_list_their_savings(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        PersonalSavings::factory(3)->create(['user_id' => $user->id]);

        // Create savings for another user — should NOT appear
        PersonalSavings::factory(2)->create();

        $response = $this->getJson('/api/v1/savings/personal', $headers);

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_user_can_create_personal_savings(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $response = $this->postJson('/api/v1/savings/personal', [
            'title'         => 'Emergency Fund',
            'target_amount' => 500000,
            'frequency'     => 'monthly',
            'start_date'    => now()->addDay()->toDateString(),
            'target_date'   => now()->addYear()->toDateString(),
        ], $headers);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Emergency Fund')
            ->assertJsonPath('data.status', 'active');
    }

    public function test_savings_creation_requires_valid_data(): void
    {
        ['headers' => $headers] = $this->actingAsUser();

        $this->postJson('/api/v1/savings/personal', [
            'title'         => '', // empty title
            'target_amount' => -100, // negative amount
        ], $headers)
            ->assertStatus(422)
            ->assertJsonStructure(['errors' => ['title', 'target_amount']]);
    }

    public function test_user_can_view_their_own_savings(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $savings = PersonalSavings::factory()->create(['user_id' => $user->id]);

        $this->getJson("/api/v1/savings/personal/{$savings->id}", $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.id', $savings->id);
    }

    public function test_user_cannot_view_another_users_savings(): void
    {
        ['headers' => $headers] = $this->actingAsUser();
        $otherSavings = PersonalSavings::factory()->create(); // different user

        $this->getJson("/api/v1/savings/personal/{$otherSavings->id}", $headers)
            ->assertStatus(404);
    }

    public function test_user_can_update_their_savings(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $savings = PersonalSavings::factory()->active()->create(['user_id' => $user->id]);

        $this->putJson("/api/v1/savings/personal/{$savings->id}", [
            'title' => 'Updated Title',
        ], $headers)
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'Updated Title');
    }

    public function test_user_can_delete_savings_with_no_balance(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $savings = PersonalSavings::factory()->create([
            'user_id'        => $user->id,
            'current_amount' => 0,
            'status'         => 'active',
        ]);

        $this->deleteJson("/api/v1/savings/personal/{$savings->id}", [], $headers)
            ->assertStatus(200);

        $this->assertSoftDeleted('personal_savings', ['id' => $savings->id]);
    }

    public function test_user_cannot_delete_savings_with_balance(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $savings = PersonalSavings::factory()->create([
            'user_id'        => $user->id,
            'current_amount' => 50000,
            'status'         => 'active',
        ]);

        $this->deleteJson("/api/v1/savings/personal/{$savings->id}", [], $headers)
            ->assertStatus(422);
    }

    public function test_user_can_deposit_into_savings(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $savings = PersonalSavings::factory()->active()->create([
            'user_id'        => $user->id,
            'current_amount' => 0,
            'target_amount'  => 100000,
        ]);

        $this->postJson("/api/v1/savings/personal/{$savings->id}/deposit", [
            'amount' => 10000,
        ], $headers)
            ->assertStatus(201);

        $this->assertDatabaseHas('personal_savings', [
            'id'             => $savings->id,
            'current_amount' => 10000,
        ]);
    }

    public function test_savings_auto_completes_when_target_reached(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $savings = PersonalSavings::factory()->active()->create([
            'user_id'        => $user->id,
            'current_amount' => 90000,
            'target_amount'  => 100000,
        ]);

        $this->postJson("/api/v1/savings/personal/{$savings->id}/deposit", [
            'amount' => 10000,
        ], $headers)->assertStatus(201);

        $this->assertDatabaseHas('personal_savings', [
            'id'     => $savings->id,
            'status' => 'completed',
        ]);
    }

    public function test_deposit_creates_transaction_record(): void
    {
        ['user' => $user, 'headers' => $headers] = $this->actingAsUser();
        $savings = PersonalSavings::factory()->active()->create([
            'user_id'        => $user->id,
            'current_amount' => 0,
            'target_amount'  => 100000,
        ]);

        $this->postJson("/api/v1/savings/personal/{$savings->id}/deposit", [
            'amount' => 5000,
        ], $headers);

        $this->assertDatabaseHas('savings_transactions', [
            'user_id'             => $user->id,
            'personal_savings_id' => $savings->id,
            'type'                => 'deposit',
            'amount'              => 5000,
        ]);
    }
}