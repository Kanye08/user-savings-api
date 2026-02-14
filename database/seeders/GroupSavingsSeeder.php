<?php

namespace Database\Seeders;

use App\Models\GroupSavings;
use App\Models\GroupSavingsMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class GroupSavingsSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->get();
        for ($i = 0; $i < 5; $i++) {
            $creator = $users->random();

            $group = GroupSavings::create([
                'created_by'               => $creator->id,
                'title'                    => fake()->randomElement([
                    'Office Thrift', 'Family Esusu', 'Investment Club',
                    'Travel Fund', 'Emergency Pool',
                ]),
                'description'              => fake()->sentence(),
                'target_amount'            => fake()->randomElement([500000, 1000000, 2000000]),
                'contribution_per_member'  => fake()->randomElement([5000, 10000, 20000]),
                'currency'                 => 'NGN',
                'max_members'              => 10,
                'frequency'                => 'monthly',
                'status'                   => 'active',
                'start_date'               => now()->subMonth()->toDateString(),
                'target_date'              => now()->addYear()->toDateString(),
                'is_private'               => false,
            ]);

            // Creator as admin
            GroupSavingsMember::create([
                'group_savings_id' => $group->id,
                'user_id'          => $creator->id,
                'role'             => 'admin',
                'status'           => 'active',
            ]);

            // Add 3–5 random members
            $otherUsers = $users->where('id', '!=', $creator->id)->random(rand(3, 5));

            foreach ($otherUsers as $member) {
                GroupSavingsMember::create([
                    'group_savings_id' => $group->id,
                    'user_id'          => $member->id,
                    'role'             => 'member',
                    'status'           => 'active',
                ]);
            }
        }

        $this->command->info('✅ Group savings seeded.');
    }
}