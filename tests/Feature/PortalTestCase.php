<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Flat;
use App\Models\Society;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Shared fixtures. Records are inserted with explicit society ids so that
 * fixtures never depend on whoever happens to be signed in.
 */
abstract class PortalTestCase extends TestCase
{
    use RefreshDatabase;

    protected static int $sequence = 0;

    protected function society(string $name = 'Lotus Orchid', string $status = Society::STATUS_ACTIVE): Society
    {
        $society = new Society([
            'name' => $name, 'address' => '1 Test Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
        ]);
        $society->status = $status;
        $society->save();

        return $society;
    }

    protected function user(?Society $society, string $role, array $overrides = []): User
    {
        $n = ++self::$sequence;

        return User::create(array_merge([
            'society_id' => $society?->id,
            'name' => ucfirst($role).' '.$n,
            'email' => $role.$n.'@test.example',
            'phone' => '9000000000',
            'password' => 'Secret@123',
            'role' => $role,
            'status' => 'active',
        ], $overrides));
    }

    protected function superAdmin(): User
    {
        return $this->user(null, User::ROLE_SUPER_ADMIN);
    }

    protected function flat(Society $society, ?User $owner, string $wing = 'A', string $number = '101', float $maintenance = 3500): Flat
    {
        $id = DB::table('flats')->insertGetId([
            'society_id' => $society->id, 'owner_id' => $owner?->id, 'wing' => $wing, 'flat_number' => $number,
            'floor' => 1, 'occupancy' => 'owner_occupied', 'maintenance_amount' => $maintenance,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return Flat::withoutGlobalScopes()->findOrFail($id);
    }

    protected function bill(Flat $flat, string $month = '2026-10', string $status = Bill::STATUS_UNPAID): Bill
    {
        $id = DB::table('bills')->insertGetId([
            'society_id' => $flat->society_id, 'flat_id' => $flat->id,
            'bill_number' => 'T-'.$flat->id.'-'.$month, 'billing_month' => $month.'-01 00:00:00',
            'amount' => 3500, 'due_date' => $month.'-15 00:00:00', 'status' => $status,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return Bill::withoutGlobalScopes()->findOrFail($id);
    }

    protected function fresh(Bill $bill): Bill
    {
        return Bill::withoutGlobalScopes()->findOrFail($bill->id);
    }
}
