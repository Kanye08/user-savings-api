<?php

namespace Database\Seeders;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Database\Seeder;

class FriendshipSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->get();

        $created = collect();

        // Create some accepted friendships
        for ($i = 0; $i < 15; $i++) {
            [$u1, $u2] = $users->random(2)->values();

            $key = $u1->id < $u2->id ? "{$u1->id}_{$u2->id}" : "{$u2->id}_{$u1->id}";

            if ($created->contains($key)) {
                continue;
            }

            Friendship::create([
                'requester_id' => $u1->id,
                'addressee_id' => $u2->id,
                'status'       => fake()->randomElement(['accepted', 'accepted', 'pending']),
                'responded_at' => now(),
            ]);

            $created->push($key);
        }

        $this->command->info('✅ Friendships seeded.');
    }
}