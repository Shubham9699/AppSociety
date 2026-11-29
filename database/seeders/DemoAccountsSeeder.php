<?php

namespace Database\Seeders;

use App\Models\Flat;
use App\Models\Society;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Creates or refreshes every demo account. The Lotus Orchid demo society must already exist.
 * Demo credentials only: change or disable before production.
 */
class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SuperAdminSeeder::class);

        $society = Society::where('name', DemoSocietySeeder::DEMO_NAME)->first();

        if (! $society) {
            throw new RuntimeException('The "'.DemoSocietySeeder::DEMO_NAME.'" demo society does not exist. Run DemoSocietySeeder (or migrate --seed) first.');
        }

        $accounts = [
            ['admin@societymanager.org', 'Sunita Deshmukh', '9000000002', User::ROLE_ADMIN],
            ['secretary@societymanager.org', 'Anil Kapoor', '9000000003', User::ROLE_SECRETARY],
            ['chairman@societymanager.org', 'Meera Iyer', '9000000004', User::ROLE_CHAIRMAN],
            ['maintenance.lead@societymanager.org', 'Rajesh Pawar', '9000000005', User::ROLE_STAFF],
            ['ramesh.patel@gmail.com', 'Ramesh Patel', '9820098200', User::ROLE_RESIDENT],
        ];

        foreach ($accounts as [$email, $name, $phone, $role]) {
            User::updateOrCreate(['email' => $email], [
                'society_id' => $society->id,
                'name' => $name,
                'phone' => $phone,
                'password' => 'Secret@123',
                'role' => $role,
                'status' => 'active',
            ]);
        }

        $ramesh = User::where('email', 'ramesh.patel@gmail.com')->first();

        $flat = Flat::firstOrNew(['society_id' => $society->id, 'wing' => 'A', 'flat_number' => '101']);
        $flat->society_id = $society->id;
        $flat->fill([
            'owner_id' => $ramesh->id,
            'floor' => 1,
            'area_sqft' => 950,
            'occupancy' => $flat->exists ? $flat->occupancy : 'owner_occupied',
            'parking_slot' => 'P-01',
            'maintenance_amount' => 3500,
        ])->save();
    }
}
