<?php

namespace Tests\Feature;

use App\Models\GroupSavings;
use App\Models\GroupSavingsMember;
use App\Models\SavingsInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationTest extends TestCase
{
    use RefreshDatabase;

    private function createGroupWithAdmin(User $admin): GroupSavings
    {
        $group = GroupSavings::create([
            'created_by'               => $admin->id,
            'title'                    => 'Test Group',
            'target_amount'            => 100000,
            'contribution_per_member'  => 10000,
            'currency'                 => 'NGN',
            'frequency'                => 'monthly',
            'status'                   => 'active',
            'start_date'               => now()->toDateString(),
        ]);

        GroupSavingsMember::create([
            'group_savings_id' => $group->id,
            'user_id'          => $admin->id,
            'role'             => 'admin',
            'status'           => 'active',
        ]);

        return $group;
    }

    public function test_group_admin_can_send_invitation_to_user(): void
    {
        ['user' => $admin, 'headers' => $headers] = $this->actingAsUser();
        $invitee = User::factory()->create();
        $group   = $this->createGroupWithAdmin($admin);

        $response = $this->postJson("/api/v1/savings/groups/{$group->id}/invitations", [
            'user_id' => $invitee->id,
        ], $headers);

        $response->assertStatus(201)
            ->assertJsonPath('data.invited_user_id', $invitee->id);

        $this->assertDatabaseHas('savings_invitations', [
            'group_savings_id' => $group->id,
            'invited_user_id'  => $invitee->id,
            'status'           => 'pending',
        ]);
    }

    public function test_non_member_cannot_send_invitation(): void
    {
        $nonMember = User::factory()->create();
        ['headers' => $headers] = ['user' => $nonMember, 'headers' => $this->authHeaders($nonMember)];

        $admin = User::factory()->create();
        $group = $this->createGroupWithAdmin($admin);

        $invitee = User::factory()->create();

        $this->postJson("/api/v1/savings/groups/{$group->id}/invitations", [
            'user_id' => $invitee->id,
        ], $headers)
            ->assertStatus(422);
    }

    public function test_user_can_accept_invitation(): void
    {
        $admin   = User::factory()->create();
        $invitee = User::factory()->create();
        $group   = $this->createGroupWithAdmin($admin);

        $invitation = SavingsInvitation::create([
            'group_savings_id' => $group->id,
            'invited_by'       => $admin->id,
            'invited_user_id'  => $invitee->id,
            'invited_email'    => $invitee->email,
            'status'           => 'pending',
            'token'            => str_repeat('a', 64),
            'expires_at'       => now()->addDays(7),
        ]);

        $headers = $this->authHeaders($invitee);

        $this->postJson("/api/v1/invitations/{$invitation->token}/respond", [
            'response' => 'accepted',
        ], $headers)
            ->assertStatus(200);

        $this->assertDatabaseHas('savings_invitations', [
            'id'     => $invitation->id,
            'status' => 'accepted',
        ]);

        // User should now be a member
        $this->assertDatabaseHas('group_savings_members', [
            'group_savings_id' => $group->id,
            'user_id'          => $invitee->id,
            'status'           => 'active',
        ]);
    }

    public function test_user_can_decline_invitation(): void
    {
        $admin   = User::factory()->create();
        $invitee = User::factory()->create();
        $group   = $this->createGroupWithAdmin($admin);

        $invitation = SavingsInvitation::create([
            'group_savings_id' => $group->id,
            'invited_by'       => $admin->id,
            'invited_user_id'  => $invitee->id,
            'invited_email'    => $invitee->email,
            'status'           => 'pending',
            'token'            => str_repeat('b', 64),
            'expires_at'       => now()->addDays(7),
        ]);

        $headers = $this->authHeaders($invitee);

        $this->postJson("/api/v1/invitations/{$invitation->token}/respond", [
            'response' => 'declined',
        ], $headers)
            ->assertStatus(200);

        $this->assertDatabaseMissing('group_savings_members', [
            'group_savings_id' => $group->id,
            'user_id'          => $invitee->id,
        ]);
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $admin   = User::factory()->create();
        $invitee = User::factory()->create();
        $group   = $this->createGroupWithAdmin($admin);

        $invitation = SavingsInvitation::create([
            'group_savings_id' => $group->id,
            'invited_by'       => $admin->id,
            'invited_user_id'  => $invitee->id,
            'invited_email'    => $invitee->email,
            'status'           => 'pending',
            'token'            => str_repeat('c', 64),
            'expires_at'       => now()->subDay(), // already expired
        ]);

        $this->postJson("/api/v1/invitations/{$invitation->token}/respond", [
            'response' => 'accepted',
        ], $this->authHeaders($invitee))
            ->assertStatus(422);
    }

    public function test_admin_can_cancel_invitation(): void
    {
        ['user' => $admin, 'headers' => $headers] = $this->actingAsUser();
        $invitee = User::factory()->create();
        $group   = $this->createGroupWithAdmin($admin);

        $invitation = SavingsInvitation::create([
            'group_savings_id' => $group->id,
            'invited_by'       => $admin->id,
            'invited_user_id'  => $invitee->id,
            'invited_email'    => $invitee->email,
            'status'           => 'pending',
            'token'            => str_repeat('d', 64),
            'expires_at'       => now()->addDays(7),
        ]);

        $this->deleteJson("/api/v1/invitations/{$invitation->id}", [], $headers)
            ->assertStatus(200);

        $this->assertDatabaseHas('savings_invitations', [
            'id'     => $invitation->id,
            'status' => 'cancelled',
        ]);
    }
}