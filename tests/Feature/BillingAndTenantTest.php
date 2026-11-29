<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use App\Services\SocietyContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BillingAndTenantTest extends PortalTestCase
{
    protected function csv(string $name, array $rows): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, implode("\n", array_map(fn ($r) => implode(',', $r), $rows))."\n");
    }

    public function test_monthly_generation_bills_each_flat_once(): void
    {
        $society = $this->society();
        $admin = $this->user($society, User::ROLE_ADMIN);
        $this->flat($society, $this->user($society, User::ROLE_RESIDENT), 'A', '101', 3500);
        $this->flat($society, $this->user($society, User::ROLE_RESIDENT), 'A', '102', 4200);
        $this->flat($society, null, 'A', '103', 4200); // unassigned: not billed

        $this->actingAs($admin)->post('/bills/generate', ['month' => '2026-10', 'due_date' => '2026-10-15'])->assertSessionHas('status');
        $this->assertSame(2, DB::table('bills')->count());
        $this->assertEquals(7700, DB::table('bills')->sum('amount'));

        // Running it again must not bill anyone twice.
        $this->actingAs($admin)->post('/bills/generate', ['month' => '2026-10', 'due_date' => '2026-10-15'])->assertSessionHas('error');
        $this->assertSame(2, DB::table('bills')->count());
    }

    public function test_single_flat_bill_rejects_a_duplicate_month(): void
    {
        $society = $this->society();
        $admin = $this->user($society, User::ROLE_ADMIN);
        $flat = $this->flat($society, $this->user($society, User::ROLE_RESIDENT));

        $payload = ['flat_id' => $flat->id, 'month' => '2026-09', 'due_date' => '2026-09-15'];
        $this->actingAs($admin)->post('/bills/generate-flat', $payload)->assertSessionHas('status');
        $this->actingAs($admin)->post('/bills/generate-flat', $payload)->assertSessionHasErrors('month');
        $this->assertSame(1, DB::table('bills')->count());
    }

    public function test_payment_proof_flow_submit_reject_resubmit_approve(): void
    {
        Storage::fake('local');
        $society = $this->society();
        $admin = $this->user($society, User::ROLE_ADMIN);
        $resident = $this->user($society, User::ROLE_RESIDENT);
        $bill = $this->bill($this->flat($society, $resident));

        // Nothing supplied: rejected.
        $this->actingAs($resident)->post("/bills/{$bill->id}/payment", [])->assertSessionHasErrors(['transaction_reference', 'proof']);

        // Wrong file type: rejected.
        $this->actingAs($resident)->post("/bills/{$bill->id}/payment", ['proof' => UploadedFile::fake()->create('proof.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('proof');

        // Submitting never marks the bill paid by itself.
        $this->actingAs($resident)->post("/bills/{$bill->id}/payment", [
            'transaction_reference' => 'UPI-123', 'proof' => UploadedFile::fake()->image('proof.png'),
        ])->assertSessionHas('status');
        $submitted = $this->fresh($bill);
        $this->assertSame(Bill::STATUS_PENDING_REVIEW, $submitted->status);
        $this->assertNull($submitted->paid_at);
        Storage::disk('local')->assertExists($submitted->proof_path);
        $firstProof = $submitted->proof_path;

        // A resident cannot review; rejecting needs a note.
        $this->actingAs($resident)->patch("/bills/{$bill->id}/review", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($admin)->patch("/bills/{$bill->id}/review", ['decision' => 'reject'])->assertSessionHasErrors('review_note');
        $this->actingAs($admin)->patch("/bills/{$bill->id}/review", ['decision' => 'reject', 'review_note' => 'Amount does not match.']);
        $this->assertSame(Bill::STATUS_REJECTED, $this->fresh($bill)->status);

        // Resident corrects and resubmits; the old file is replaced.
        $this->actingAs($resident)->post("/bills/{$bill->id}/payment", ['proof' => UploadedFile::fake()->image('again.jpg')]);
        $resubmitted = $this->fresh($bill);
        $this->assertSame(Bill::STATUS_PENDING_REVIEW, $resubmitted->status);
        Storage::disk('local')->assertMissing($firstProof);

        $this->actingAs($admin)->patch("/bills/{$bill->id}/review", ['decision' => 'approve']);
        $paid = $this->fresh($bill);
        $this->assertSame(Bill::STATUS_PAID, $paid->status);
        $this->assertNotNull($paid->paid_at);
        $this->assertSame($admin->id, $paid->reviewed_by);

        // A paid bill accepts no further submissions.
        $this->actingAs($resident)->post("/bills/{$bill->id}/payment", ['transaction_reference' => 'X'])->assertSessionHas('error');

        // Private file paths never reach the activity log.
        $this->assertSame(0, DB::table('activity_logs')->where('properties', 'like', '%payment-proofs%')->count());
    }

    public function test_residents_only_reach_their_own_bills_and_proofs(): void
    {
        Storage::fake('local');
        $society = $this->society();
        $owner = $this->user($society, User::ROLE_RESIDENT);
        $neighbour = $this->user($society, User::ROLE_RESIDENT);
        $bill = $this->bill($this->flat($society, $owner, 'A', '101'));
        $this->flat($society, $neighbour, 'A', '102');

        $this->actingAs($owner)->post("/bills/{$bill->id}/payment", ['proof' => UploadedFile::fake()->image('p.png')]);

        $this->actingAs($neighbour)->get('/billing')->assertOk()->assertDontSee($bill->bill_number);
        $this->actingAs($neighbour)->get("/bills/{$bill->id}/pdf")->assertForbidden();
        $this->actingAs($neighbour)->get("/bills/{$bill->id}/proof")->assertForbidden();
        $this->actingAs($neighbour)->post("/bills/{$bill->id}/payment", ['transaction_reference' => 'HACK'])->assertForbidden();

        $this->actingAs($owner)->get('/billing')->assertOk()->assertSee($bill->bill_number);
        $this->actingAs($owner)->get("/bills/{$bill->id}/proof")->assertOk();
        $pdf = $this->actingAs($owner)->get("/bills/{$bill->id}/pdf")->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_resident_import_is_all_or_nothing(): void
    {
        $society = $this->society();
        $admin = $this->user($society, User::ROLE_ADMIN);
        $header = ['name', 'email', 'phone', 'password', 'wing', 'flat_number', 'floor', 'area_sqft', 'occupancy', 'parking_slot', 'maintenance_amount'];
        $good = ['Asha K', 'asha@test.example', '9820011111', 'Secret@123', 'A', '101', '1', '850', 'owner_occupied', 'P-1', '3500'];
        $bad = ['Vikram S', 'not-an-email', '9820022222', 'short', 'B', '204', '2', '1100', 'rented', '', '4200'];

        $this->actingAs($admin)->post('/residents/import', ['file' => $this->csv('r.csv', [$header, $good, $bad])])
            ->assertSessionHas('import_errors');
        $this->assertDatabaseMissing('users', ['email' => 'asha@test.example']);
        $this->assertSame(0, DB::table('flats')->count());

        $good2 = ['Vikram S', 'vikram@test.example', '9820022222', 'Secret@123', 'B', '204', '2', '1100', 'rented', '', '4200'];
        $this->actingAs($admin)->post('/residents/import', ['file' => $this->csv('r.csv', [$header, $good, $good2])])
            ->assertSessionHas('status');
        $this->assertSame(2, DB::table('users')->where('role', 'resident')->where('society_id', $society->id)->count());
        $this->assertSame(2, DB::table('flats')->where('society_id', $society->id)->count());

        // More than 500 rows is refused outright.
        $rows = [$header];
        for ($i = 0; $i < 501; $i++) {
            $rows[] = ["R{$i}", "bulk{$i}@test.example", '9820000000', 'Secret@123', 'C', (string) $i, '1', '800', 'vacant', '', '3000'];
        }
        $this->actingAs($admin)->post('/residents/import', ['file' => $this->csv('big.csv', $rows)])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('users', ['email' => 'bulk0@test.example']);
    }

    public function test_bill_import_validates_whole_file_and_blocks_duplicates(): void
    {
        $society = $this->society();
        $admin = $this->user($society, User::ROLE_ADMIN);
        $this->flat($society, $this->user($society, User::ROLE_RESIDENT), 'A', '101');
        $header = ['wing', 'flat_number', 'billing_month', 'amount', 'due_date', 'status', 'transaction_reference', 'paid_on'];

        $this->actingAs($admin)->post('/bills/import', ['file' => $this->csv('b.csv', [
            $header,
            ['A', '101', '2026-08', '3500', '2026-08-15', 'paid', 'UPI-1', '2026-08-10'],
            ['A', '999', '2026-08', '3500', '2026-08-15', 'unpaid', '', ''], // unknown flat
        ])])->assertSessionHas('import_errors');
        $this->assertSame(0, DB::table('bills')->count());

        $this->actingAs($admin)->post('/bills/import', ['file' => $this->csv('b.csv', [
            $header,
            ['A', '101', '2026-08', '3500', '2026-08-15', 'paid', 'UPI-1', '2026-08-10'],
            ['A', '101', '2026-09', '3500', '2026-09-15', 'unpaid', '', ''],
        ])])->assertSessionHas('status');
        $this->assertSame(2, DB::table('bills')->count());
        $this->assertSame(1, DB::table('bills')->where('status', 'paid')->count());

        $this->actingAs($admin)->post('/bills/import', ['file' => $this->csv('b.csv', [
            $header, ['A', '101', '2026-08', '3500', '2026-08-15', 'unpaid', '', ''],
        ])])->assertSessionHas('import_errors');
        $this->assertSame(2, DB::table('bills')->count());
    }

    public function test_tenant_records_owner_manages_own_flat_managers_review_super_admin_excluded(): void
    {
        Storage::fake('local');
        $society = $this->society();
        $admin = $this->user($society, User::ROLE_ADMIN);
        $owner = $this->user($society, User::ROLE_RESIDENT);
        $neighbour = $this->user($society, User::ROLE_RESIDENT);
        $flat = $this->flat($society, $owner, 'A', '101');
        $otherFlat = $this->flat($society, $neighbour, 'A', '102');
        $tenant = ['name' => 'Karan Malhotra', 'phone' => '9811100011', 'email' => 'karan@test.example'];

        // Cannot manage a tenant for someone else's flat.
        $this->actingAs($owner)->post('/tenants', $tenant + ['flat_id' => $otherFlat->id])->assertSessionHasErrors('flat_id');

        // Agreement must be a PDF.
        $this->actingAs($owner)->post('/tenants', $tenant + ['flat_id' => $flat->id, 'agreement' => UploadedFile::fake()->image('a.png')])
            ->assertSessionHasErrors('agreement');

        $this->actingAs($owner)->post('/tenants', $tenant + ['flat_id' => $flat->id, 'agreement' => UploadedFile::fake()->create('a.pdf', 200, 'application/pdf')])
            ->assertRedirect('/tenants');
        $this->assertDatabaseHas('tenants', ['flat_id' => $flat->id, 'name' => 'Karan Malhotra', 'society_id' => $society->id]);
        $this->assertDatabaseHas('flats', ['id' => $flat->id, 'occupancy' => 'rented']);
        $tenantId = DB::table('tenants')->value('id');

        // No user account is ever created for a tenant.
        $this->assertDatabaseMissing('users', ['email' => 'karan@test.example']);

        // Managers can review and download; neighbours, staff and the Super Admin cannot.
        $this->actingAs($admin)->get('/tenants')->assertOk()->assertSee('Karan Malhotra');
        $this->actingAs($admin)->get("/tenants/{$tenantId}/agreement")->assertOk();
        $this->actingAs($neighbour)->get("/tenants/{$tenantId}/agreement")->assertForbidden();
        $this->actingAs($neighbour)->delete("/tenants/{$tenantId}")->assertForbidden();
        $this->actingAs($admin)->delete("/tenants/{$tenantId}")->assertForbidden();
        $super = $this->superAdmin();
        $this->actingAs($super)->withSession([SocietyContext::SESSION_KEY => $society->id])->get('/tenants')->assertForbidden();
        $this->actingAs($super)->withSession([SocietyContext::SESSION_KEY => $society->id])->get("/tenants/{$tenantId}/agreement")->assertForbidden();

        // Owner updates, then removes.
        $this->actingAs($owner)->post('/tenants', ['name' => 'Karan M', 'phone' => '9811100011', 'flat_id' => $flat->id])->assertRedirect('/tenants');
        $this->assertSame(1, DB::table('tenants')->count());
        $this->assertDatabaseHas('tenants', ['id' => $tenantId, 'name' => 'Karan M']);
        $this->actingAs($owner)->delete("/tenants/{$tenantId}")->assertRedirect('/tenants');
        $this->assertSame(0, DB::table('tenants')->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
