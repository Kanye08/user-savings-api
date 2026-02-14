<?php

namespace Tests\Unit\Services;

use App\Models\PersonalSavings;
use App\Models\User;
use App\Services\PersonalSavingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PersonalSavingsServiceTest extends TestCase
{
    use RefreshDatabase;

    private PersonalSavingsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PersonalSavingsService();
    }

    public function test_create_savings_returns_model(): void
    {
        $user    = User::factory()->create();
        $savings = $this->service->create($user, [
            'title'         => 'Test Fund',
            'target_amount' => 200000,
            'frequency'     => 'monthly',
            'start_date'    => now()->addDay()->toDateString(),
        ]);

        $this->assertInstanceOf(PersonalSavings::class, $savings);
        $this->assertEquals($user->id, $savings->user_id);
        $this->assertEquals('active', $savings->status);
    }

    public function test_cannot_update_completed_savings(): void
    {
        $user    = User::factory()->create();
        $savings = PersonalSavings::factory()->completed()->create(['user_id' => $user->id]);

        $this->expectException(ValidationException::class);

        $this->service->update($user, $savings, ['title' => 'New Title']);
    }

    public function test_cannot_delete_savings_with_balance(): void
    {
        $user    = User::factory()->create();
        $savings = PersonalSavings::factory()->create([
            'user_id'        => $user->id,
            'current_amount' => 10000,
            'status'         => 'active',
        ]);

        $this->expectException(ValidationException::class);

        $this->service->delete($user, $savings);
    }

    public function test_deposit_increments_current_amount(): void
    {
        $user    = User::factory()->create();
        $savings = PersonalSavings::factory()->active()->create([
            'user_id'        => $user->id,
            'current_amount' => 0,
            'target_amount'  => 100000,
        ]);

        $this->service->deposit($user, $savings, ['amount' => 50000]);

        $this->assertDatabaseHas('personal_savings', [
            'id'             => $savings->id,
            'current_amount' => 50000,
        ]);
    }

    public function test_deposit_into_non_active_savings_throws(): void
    {
        $user    = User::factory()->create();
        $savings = PersonalSavings::factory()->create([
            'user_id' => $user->id,
            'status'  => 'paused',
        ]);

        $this->expectException(ValidationException::class);

        $this->service->deposit($user, $savings, ['amount' => 5000]);
    }

    public function test_progress_percentage_is_calculated_correctly(): void
    {
        $user    = User::factory()->create();
        $savings = PersonalSavings::factory()->create([
            'user_id'        => $user->id,
            'current_amount' => 25000,
            'target_amount'  => 100000,
        ]);

        $this->assertEquals(25.0, $savings->progress_percentage);
    }
}