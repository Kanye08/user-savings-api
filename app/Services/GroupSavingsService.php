<?php

namespace App\Services;

use App\Models\GroupSavings;
use App\Models\GroupSavingsMember;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Traits\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class GroupSavingsService
{
    use AuditLogger;

    /**
     * List public group savings plans (with optional filters).
     */
    public function listPublic(array $filters = []): LengthAwarePaginator
    {
        return GroupSavings::with(['creator:id,first_name,last_name', 'activeMembers'])
            ->where('is_private', false)
            ->where('status', '!=', 'cancelled')
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * List group savings created by a user.
     */
    public function listForUser(User $user, array $filters = []): LengthAwarePaginator
    {
        return $user->groupSavingsCreated()
            ->with('activeMembers')
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 15);
    }

    /**
     * List all groups a user is a member of.
     */
    public function listMemberships(User $user): LengthAwarePaginator
    {
        return GroupSavings::whereHas('members', fn ($q) => $q->where('user_id', $user->id)->where('status', 'active'))
            ->with('creator:id,first_name,last_name')
            ->orderByDesc('created_at')
            ->paginate(15);
    }

    /**
     * Create a new group savings plan.
     */
    public function create(User $user, array $data): GroupSavings
    {
        $savings = GroupSavings::create([
            'created_by'               => $user->id,
            'title'                    => $data['title'],
            'description'              => $data['description'] ?? null,
            'target_amount'            => $data['target_amount'],
            'contribution_per_member'  => $data['contribution_per_member'],
            'currency'                 => $data['currency'] ?? 'NGN',
            'max_members'              => $data['max_members'] ?? 10,
            'frequency'                => $data['frequency'],
            'start_date'               => $data['start_date'],
            'target_date'              => $data['target_date'] ?? null,
            'is_private'               => $data['is_private'] ?? false,
        ]);

        // Creator automatically becomes the group admin/member
        GroupSavingsMember::create([
            'group_savings_id' => $savings->id,
            'user_id'          => $user->id,
            'role'             => 'admin',
            'status'           => 'active',
        ]);

        $this->log('savings.group.created', $user, null, ['group_id' => $savings->id]);

        return $savings->load('creator', 'activeMembers');
    }

    /**
     * Find a specific group (with availability check).
     */
    public function findOrFail(string $id): GroupSavings
    {
        return GroupSavings::with(['creator:id,first_name,last_name', 'activeMembers.user:id,first_name,last_name'])
            ->findOrFail($id);
    }

    /**
     * Update a group savings plan (only the creator can do this).
     */
    public function update(User $user, GroupSavings $group, array $data): GroupSavings
    {
        if ($group->created_by !== $user->id && ! $user->isAdmin()) {
            throw ValidationException::withMessages(['group' => ['Unauthorized.']]);
        }

        if (in_array($group->status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages(['status' => ['Cannot update a ' . $group->status . ' group.']]);
        }

        $group->update(array_filter([
            'title'       => $data['title'] ?? null,
            'description' => $data['description'] ?? null,
            'target_date' => $data['target_date'] ?? null,
            'is_private'  => isset($data['is_private']) ? (bool) $data['is_private'] : null,
            'status'      => $data['status'] ?? null,
        ], fn ($v) => ! is_null($v)));

        $this->log('savings.group.updated', $user, null, ['group_id' => $group->id]);

        return $group->fresh()->load('creator', 'activeMembers');
    }

    /**
     * Delete a group (only creator, only if no activity).
     */
    public function delete(User $user, GroupSavings $group): void
    {
        if ($group->created_by !== $user->id && ! $user->isAdmin()) {
            throw ValidationException::withMessages(['group' => ['Unauthorized.']]);
        }

        if ($group->transactions()->exists()) {
            throw ValidationException::withMessages([
                'group' => ['Cannot delete a group with transaction history.'],
            ]);
        }

        $group->delete();
        $this->log('savings.group.deleted', $user, null, ['group_id' => $group->id]);
    }

    /**
     * Remove a member from a group (by group admin).
     */
    public function removeMember(User $actor, GroupSavings $group, string $memberId): void
    {
        // Must be group creator or platform admin
        if ($group->created_by !== $actor->id && ! $actor->isAdmin()) {
            throw ValidationException::withMessages(['group' => ['Unauthorized.']]);
        }

        $member = GroupSavingsMember::where('group_savings_id', $group->id)
            ->where('user_id', $memberId)
            ->where('status', 'active')
            ->firstOrFail();

        // Cannot remove the group creator
        if ($memberId === $group->created_by) {
            throw ValidationException::withMessages(['member' => ['Cannot remove the group creator.']]);
        }

        $member->update(['status' => 'removed']);

        $this->log('savings.group.member_removed', $actor, null, [
            'group_id'  => $group->id,
            'member_id' => $memberId,
        ]);
    }

    /**
     * Record a contribution to a group savings plan.
     */
    public function contribute(User $user, GroupSavings $group, array $data): SavingsTransaction
    {
        // Verify user is an active member
        $membership = GroupSavingsMember::where('group_savings_id', $group->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            throw ValidationException::withMessages(['group' => ['You are not an active member of this group.']]);
        }

        if ($group->status !== 'active') {
            throw ValidationException::withMessages(['status' => ['Group is not accepting contributions right now.']]);
        }

        $amount = (float) $data['amount'];

        $transaction = SavingsTransaction::create([
            'user_id'           => $user->id,
            'group_savings_id'  => $group->id,
            'type'              => 'deposit',
            'amount'            => $amount,
            'currency'          => $group->currency,
            'status'            => 'success',
            'payment_channel'   => $data['payment_channel'] ?? 'manual',
            'note'              => $data['note'] ?? null,
        ]);

        // Update member contribution total
        $membership->increment('total_contributed', $amount);

        $this->log('savings.group.contribute', $user, null, [
            'group_id' => $group->id,
            'amount'   => $amount,
        ]);

        return $transaction;
    }
}