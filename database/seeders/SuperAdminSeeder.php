<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates or resets the Platform Super Admin demo account.
 * Demo credentials only: change or disable before production.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'superadmin@societymanager.org'],
            [
                'society_id' => null,
                'name' => 'Platform Super Admin',
                'phone' => '9000000001',
                'password' => 'Secret@123',
                'role' => User::ROLE_SUPER_ADMIN,
                'status' => 'active',
            ]
        );
    }
}
