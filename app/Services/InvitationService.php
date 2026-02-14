<?php

namespace App\Services;

use App\Models\GroupSavings;
use App\Models\GroupSavingsMember;
use App\Models\SavingsInvitation;
use App\Models\User;
use App\Traits\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class InvitationService
{
    use AuditLogger;

    /**
     * List invitations received by a user.
     */
    public function listReceived(User $user): LengthAwarePaginator
    {
        return SavingsInvitation::with([
            'groupSavings:id,title,currency,status',
            'invitedBy:id,first_name,last_name',
        ])
            ->where('invited_user_id', $user->id)
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->orderByDesc('created_at')
            ->paginate(20);
    }

    /**
     * List invitations sent by a user for a given group.
     */
    public function listSentForGroup(User $user, GroupSavings $group): LengthAwarePaginator
    {
        $this->assertIsGroupAdmin($user, $group);

        return SavingsInvitation::with('invitedUser:id,first_name,last_name,email')
            ->where('group_savings_id', $group->id)
            ->orderByDesc('created_at')
            ->paginate(20);
    }

    /**
     * Send an invitation to a user or email.
     */
    public function sendInvitation(User $sender, GroupSavings $group, array $data): SavingsInvitation
    {
        // Only group admin or platform admin can invite
        $this->assertIsGroupAdmin($sender, $group);

        if ($group->isFull()) {
            throw ValidationException::withMessages(['group' => ['This group is full.']]);
        }

        if ($group->status !== 'active' && $group->status !== 'pending') {
            throw ValidationException::withMessages(['group' => ['Cannot invite to a ' . $group->status . ' group.']]);
        }

        // Resolve invited user if email is provided
        $invitedUser  = null;
        $invitedEmail = null;

        if (isset($data['user_id'])) {
            $invitedUser = User::where('id', $data['user_id'])->where('status', 'active')->firstOrFail();

            // Check not already a member
            if (GroupSavingsMember::where('group_savings_id', $group->id)->where('user_id', $invitedUser->id)->exists()) {
                throw ValidationException::withMessages(['user_id' => ['This user is already a member.']]);
            }

            // Check for pending invite
            if (SavingsInvitation::where('group_savings_id', $group->id)
                ->where('invited_user_id', $invitedUser->id)
                ->where('status', 'pending')
                ->where('expires_at', '>', now())
                ->exists()) {
                throw ValidationException::withMessages(['user_id' => ['A pending invitation already exists for this user.']]);
            }
        } elseif (isset($data['email'])) {
            $invitedEmail = strtolower(trim($data['email']));

            // Resolve if user exists with this email
            $invitedUser = User::where('email', $invitedEmail)->first();
        } else {
            throw ValidationException::withMessages(['user_id' => ['Provide either a user_id or an email.']]);
        }

        $invitation = SavingsInvitation::create([
            'group_savings_id' => $group->id,
            'invited_by'       => $sender->id,
            'invited_user_id'  => $invitedUser?->id,
            'invited_email'    => $invitedEmail ?? $invitedUser?->email,
            'message'          => $data['message'] ?? null,
        ]);

        $this->log('invitation.sent', $sender, null, [
            'group_id'   => $group->id,
            'invite_id'  => $invitation->id,
        ]);

        return $invitation->load('groupSavings:id,title', 'invitedUser:id,first_name,last_name,email');
    }

    /**
     * Accept or decline an invitation.
     */
    public function respond(User $user, string $token, string $response): SavingsInvitation
    {
        $invitation = SavingsInvitation::where('token', $token)
            ->where(function ($q) use ($user) {
                $q->where('invited_user_id', $user->id)
                  ->orWhere('invited_email', $user->email);
            })
            ->firstOrFail();

        if (! $invitation->isPending()) {
            throw ValidationException::withMessages(['token' => ['This invitation is no longer valid.']]);
        }

        $invitation->update([
            'status'       => $response,
            'responded_at' => now(),
        ]);

        if ($response === 'accepted') {
            $this->joinGroupFromInvitation($user, $invitation);
        }

        $this->log('invitation.' . $response, $user, null, ['invitation_id' => $invitation->id]);

        return $invitation->load('groupSavings:id,title');
    }

    /**
     * Cancel a sent invitation (by sender or group admin).
     */
    public function cancel(User $user, string $invitationId): void
    {
        $invitation = SavingsInvitation::where('id', $invitationId)
            ->where('status', 'pending')
            ->firstOrFail();

        if ($invitation->invited_by !== $user->id && ! $user->isAdmin()) {
            throw ValidationException::withMessages(['invitation' => ['Unauthorized.']]);
        }

        $invitation->update(['status' => 'cancelled']);

        $this->log('invitation.cancelled', $user, null, ['invitation_id' => $invitationId]);
    }

    // ------------------------------------------------------------------
    // Private Helpers
    // ------------------------------------------------------------------

    private function assertIsGroupAdmin(User $user, GroupSavings $group): void
    {
        $isGroupAdmin = GroupSavingsMember::where('group_savings_id', $group->id)
            ->where('user_id', $user->id)
            ->where('role', 'admin')
            ->where('status', 'active')
            ->exists();

        if (! $isGroupAdmin && ! $user->isAdmin()) {
            throw ValidationException::withMessages(['group' => ['Unauthorized. Only group admins can do this.']]);
        }
    }

    private function joinGroupFromInvitation(User $user, SavingsInvitation $invitation): void
    {
        $group = $invitation->groupSavings;

        if ($group->isFull()) {
            throw ValidationException::withMessages(['group' => ['Group is now full.']]);
        }

        GroupSavingsMember::firstOrCreate(
            ['group_savings_id' => $group->id, 'user_id' => $user->id],
            ['role' => 'member', 'status' => 'active']
        );

        // Activate group if minimum members threshold met (business rule: 2+)
        if ($group->status === 'pending' && $group->activeMembers()->count() >= 2) {
            $group->update(['status' => 'active']);
        }
    }
}