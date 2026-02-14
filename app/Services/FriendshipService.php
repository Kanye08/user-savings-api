<?php

namespace App\Services;

use App\Models\Friendship;
use App\Models\User;
use App\Traits\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class FriendshipService
{
    use AuditLogger;

    /**
     * Get paginated friend list for a user.
     */
    public function listFriends(User $user): LengthAwarePaginator
    {
        return User::where(function ($q) use ($user) {
            $q->whereHas('sentFriendRequests', fn ($q2) => $q2
                ->where('addressee_id', $user->id)
                ->where('status', 'accepted'))
                ->orWhereHas('receivedFriendRequests', fn ($q2) => $q2
                    ->where('requester_id', $user->id)
                    ->where('status', 'accepted'));
        })
            ->select('id', 'first_name', 'last_name', 'email', 'avatar_url')
            ->paginate(20);
    }

    /**
     * Pending requests (received by user).
     */
    public function pendingRequests(User $user): LengthAwarePaginator
    {
        return Friendship::with('requester:id,first_name,last_name,email,avatar_url')
            ->where('addressee_id', $user->id)
            ->where('status', 'pending')
            ->orderByDesc('created_at')
            ->paginate(20);
    }

    /**
     * Send a friend request.
     */
    public function sendRequest(User $requester, string $addresseeId): Friendship
    {
        if ($requester->id === $addresseeId) {
            throw ValidationException::withMessages([
                'user_id' => ['You cannot send a friend request to yourself.'],
            ]);
        }

        $addressee = User::where('id', $addresseeId)->where('status', 'active')->firstOrFail();

        // Check for existing relationship in either direction
        $exists = Friendship::where(function ($q) use ($requester, $addresseeId) {
            $q->where('requester_id', $requester->id)->where('addressee_id', $addresseeId);
        })->orWhere(function ($q) use ($requester, $addresseeId) {
            $q->where('requester_id', $addresseeId)->where('addressee_id', $requester->id);
        })->first();

        if ($exists) {
            if ($exists->status === 'accepted') {
                throw ValidationException::withMessages(['user_id' => ['You are already friends.']]);
            }
            if ($exists->status === 'pending') {
                throw ValidationException::withMessages(['user_id' => ['A friend request already exists.']]);
            }
            if ($exists->status === 'blocked') {
                throw ValidationException::withMessages(['user_id' => ['Cannot send request to this user.']]);
            }
        }

        $friendship = Friendship::create([
            'requester_id' => $requester->id,
            'addressee_id' => $addresseeId,
            'status'       => 'pending',
        ]);

        $this->log('friend.request_sent', $requester, null, ['addressee_id' => $addresseeId]);

        return $friendship->load('addressee:id,first_name,last_name,email');
    }

    /**
     * Respond to a friend request (accept/decline).
     */
    public function respondToRequest(User $addressee, string $friendshipId, string $response): Friendship
    {
        $friendship = Friendship::where('id', $friendshipId)
            ->where('addressee_id', $addressee->id)
            ->where('status', 'pending')
            ->firstOrFail();

        $friendship->update([
            'status'       => $response,  // 'accepted' or 'declined'
            'responded_at' => now(),
        ]);

        $this->log('friend.request_' . $response, $addressee, null, ['friendship_id' => $friendshipId]);

        return $friendship->load('requester:id,first_name,last_name,email');
    }

    /**
     * Remove a friend.
     */
    public function removeFriend(User $user, string $friendId): void
    {
        $friendship = Friendship::where('status', 'accepted')
            ->where(function ($q) use ($user, $friendId) {
                $q->where('requester_id', $user->id)->where('addressee_id', $friendId);
            })->orWhere(function ($q) use ($user, $friendId) {
                $q->where('requester_id', $friendId)->where('addressee_id', $user->id);
            })->firstOrFail();

        $friendship->delete();

        $this->log('friend.removed', $user, null, ['friend_id' => $friendId]);
    }
}