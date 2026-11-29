<?php

namespace Database\Seeders;

use App\Models\Flat;
use App\Models\Society;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Ten extra resident accounts, each with a flat. Local testing only (example.com addresses).
 * Uses Lotus Orchid when present, or the only society if the database has exactly one.
 */
class DemoResidentsSeeder extends Seeder
{
    public function run(): void
    {
        $society = Society::where('name', DemoSocietySeeder::DEMO_NAME)->first();

        if (! $society) {
            if (Society::count() !== 1) {
                throw new RuntimeException('Cannot choose a society: "'.DemoSocietySeeder::DEMO_NAME.'" is missing and the database does not contain exactly one society.');
            }
            $society = Society::first();
        }

        $residents = [
            ['Priya Nair', 'A', '102', 1, 950, 3500],
            ['Arjun Mehta', 'A', '201', 2, 1100, 4200],
            ['Kavita Rao', 'A', '202', 2, 1100, 4200],
            ['Imran Sheikh', 'A', '301', 3, 1250, 4800],
            ['Deepa Menon', 'B', '101', 1, 780, 2900],
            ['Sanjay Gupta', 'B', '102', 1, 780, 2900],
            ['Farah Khan', 'B', '201', 2, 900, 3300],
            ['Nikhil Bose', 'B', '202', 2, 900, 3300],
            ['Lakshmi Pillai', 'C', '101', 1, 1400, 5500],
            ['Rohit Verma', 'C', '102', 1, 1400, 5500],
        ];

        foreach ($residents as $i => [$name, $wing, $number, $floor, $area, $maintenance]) {
            $email = strtolower(str_replace(' ', '.', $name)).'@example.com';

            $user = User::updateOrCreate(['email' => $email], [
                'society_id' => $society->id,
                'name' => $name,
                'phone' => '98200'.str_pad((string) (10000 + $i), 5, '0', STR_PAD_LEFT),
                'password' => 'Secret@123',
                'role' => User::ROLE_RESIDENT,
                'status' => 'active',
            ]);

            $flat = Flat::firstOrNew(['society_id' => $society->id, 'wing' => $wing, 'flat_number' => $number]);
            $flat->society_id = $society->id;
            $flat->fill([
                'owner_id' => $user->id,
                'floor' => $floor,
                'area_sqft' => $area,
                'occupancy' => $flat->exists ? $flat->occupancy : 'owner_occupied',
                'parking_slot' => 'P-'.str_pad((string) ($i + 2), 2, '0', STR_PAD_LEFT),
                'maintenance_amount' => $maintenance,
            ])->save();
        }
    }
}
