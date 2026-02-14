<?php

namespace Database\Seeders;

use App\Models\PersonalSavings;
use App\Models\User;
use Illuminate\Database\Seeder;

class PersonalSavingsSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::where('role', 'user')->take(10)->get();

        foreach ($users as $user) {
            PersonalSavings::factory(2)->create(['user_id' => $user->id]);
        }

        $this->command->info('✅ Personal savings seeded.');
    }
}