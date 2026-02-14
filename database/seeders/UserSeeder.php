<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin
        User::factory()->create([
            'first_name' => 'Super',
            'last_name'  => 'Admin',
            'email'      => 'superadmin@arrivo.app',
            'password'   => Hash::make('SuperAdmin@123'),
            'role'       => 'super_admin',
            'status'     => 'active',
            'phone'      => '+2348000000000',
        ]);

        // Admin
        User::factory()->create([
            'first_name' => 'Platform',
            'last_name'  => 'Admin',
            'email'      => 'admin@arrivo.app',
            'password'   => Hash::make('Admin@123456'),
            'role'       => 'admin',
            'status'     => 'active',
            'phone'      => '+2348000000001',
        ]);

        // Regular test users
        User::factory()->create([
            'first_name' => 'Ada',
            'last_name'  => 'Okonkwo',
            'email'      => 'ada@example.com',
            'password'   => Hash::make('User@123'),
            'phone'      => '+2348012345678',
        ]);

        User::factory()->create([
            'first_name' => 'Chidi',
            'last_name'  => 'Nwachukwu',
            'email'      => 'chidi@example.com',
            'password'   => Hash::make('User@123'),
            'phone'      => '+2348012345679',
        ]);

        // Additional fake users for testing
        User::factory(20)->create();

        $this->command->info('✅ Users seeded. Test credentials:');
        $this->command->info('   Super Admin → superadmin@arrivo.app / SuperAdmin@123');
        $this->command->info('   Admin       → admin@arrivo.app / Admin@123456');
        $this->command->info('   User        → ada@example.com / User@123456');
    }
}