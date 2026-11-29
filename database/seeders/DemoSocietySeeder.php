<?php

namespace Database\Seeders;

use App\Models\Society;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the approved "Lotus Orchid" demo society, plus one pending society
 * so the Super Admin approval flow has something to act on.
 */
class DemoSocietySeeder extends Seeder
{
    public const DEMO_NAME = 'Lotus Orchid';

    public function run(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPER_ADMIN)->first();

        $lotus = Society::firstOrNew(['name' => self::DEMO_NAME]);
        $lotus->fill([
            'registration_number' => 'MH/HSG/2015/04521',
            'address' => 'Plot 14, Baner Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411045',
            'contact_email' => 'admin@societymanager.org',
            'contact_phone' => '9000000002',
        ]);
        $lotus->status = Society::STATUS_ACTIVE;
        $lotus->approved_by = $superAdmin?->id;
        $lotus->approved_at ??= now();
        $lotus->save();

        if (! Society::where('name', 'Green Meadows CHS')->exists()) {
            $pending = new Society([
                'name' => 'Green Meadows CHS',
                'address' => '22 Lake View Road',
                'city' => 'Thane',
                'state' => 'Maharashtra',
                'pincode' => '400601',
                'contact_email' => 'office@greenmeadows.example.com',
                'contact_phone' => '9000000050',
            ]);
            $pending->status = Society::STATUS_PENDING;
            $pending->save();

            User::create([
                'society_id' => $pending->id,
                'name' => 'Neha Joshi',
                'email' => 'office@greenmeadows.example.com',
                'phone' => '9000000050',
                'password' => 'Secret@123',
                'role' => User::ROLE_ADMIN,
                'status' => 'pending',
            ]);
        }
    }
}
