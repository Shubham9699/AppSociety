<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\User;
use App\Services\SocietyContext;
use Illuminate\Support\Facades\DB;

class AuthorizationAndIsolationTest extends PortalTestCase
{
    protected function residentPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asha Kulkarni', 'email' => 'asha@test.example', 'phone' => '9820011111', 'password' => 'Secret@123',
            'wing' => 'B', 'flat_number' => '204', 'floor' => 2, 'area_sqft' => 900, 'occupancy' => 'owner_occupied',
            'parking_slot' => 'P-9', 'maintenance_amount' => 4200,
        ], $overrides);
    }

    public function test_managers_can_create_residents_with_a_flat(): void
    {
        $society = $this->society();

        foreach ([User::ROLE_ADMIN, User::ROLE_SECRETARY, User::ROLE_CHAIRMAN] as $i => $role) {
            $this->actingAs($this->user($society, $role))
                ->post('/residents', $this->residentPayload(['email' => "r{$i}@test.example", 'flat_number' => "20{$i}"]))
                ->assertRedirect('/directory');
        }

        $this->assertSame(3, DB::table('users')->where('role', 'resident')->where('society_id', $society->id)->count());
        $this->assertDatabaseHas('flats', ['society_id' => $society->id, 'wing' => 'B', 'flat_number' => '200', 'maintenance_amount' => 4200]);
    }

    public function test_staff_residents_and_super_admin_cannot_create_residents(): void
    {
        $society = $this->society();

        $this->actingAs($this->user($society, User::ROLE_STAFF))->post('/residents', $this->residentPayload())->assertForbidden();
        $this->actingAs($this->user($society, User::ROLE_RESIDENT))->post('/residents', $this->residentPayload())->assertForbidden();
        $this->actingAs($this->superAdmin())->withSession([SocietyContext::SESSION_KEY => $society->id])
            ->post('/residents', $this->residentPayload())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'asha@test.example']);
    }

    public function test_a_flat_cannot_be_assigned_to_two_residents(): void
    {
        $society = $this->society();
        $this->flat($society, $this->user($society, User::ROLE_RESIDENT), 'B', '204');

        $this->actingAs($this->user($society, User::ROLE_ADMIN))->post('/residents', $this->residentPayload())
            ->assertSessionHasErrors('flat_number');
        $this->assertDatabaseMissing('users', ['email' => 'asha@test.example']);
    }

    public function test_team_member_creation_rules(): void
    {
        $society = $this->society();
        $member = ['name' => 'New Person', 'email' => 'new@test.example', 'phone' => '9811111111', 'password' => 'Secret@123'];

        // Staff and residents cannot add team members.
        $this->actingAs($this->user($society, User::ROLE_STAFF))->post('/society-members', $member + ['role' => 'staff'])->assertForbidden();

        // A society Admin can create any team role, but never a resident or super admin through this route.
        $admin = $this->user($society, User::ROLE_ADMIN);
        $this->actingAs($admin)->post('/society-members', $member + ['role' => 'super_admin'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->post('/society-members', $member + ['role' => 'resident'])->assertSessionHasErrors('role');
        $this->actingAs($admin)->post('/society-members', $member + ['role' => 'secretary'])->assertRedirect('/directory');
        $this->assertDatabaseHas('users', ['email' => 'new@test.example', 'role' => 'secretary', 'society_id' => $society->id]);

        // The Super Admin can only create an Admin, and only inside an opened workspace.
        $super = $this->superAdmin();
        $second = ['name' => 'Second', 'email' => 'second@test.example', 'phone' => '9811111112', 'password' => 'Secret@123'];
        $this->actingAs($super)->post('/society-members', $second + ['role' => 'admin'])->assertRedirect('/dashboard');
        $this->assertDatabaseMissing('users', ['email' => 'second@test.example']);
        $this->actingAs($super)->withSession([SocietyContext::SESSION_KEY => $society->id])
            ->post('/society-members', $second + ['role' => 'staff'])->assertSessionHasErrors('role');
        $this->actingAs($super)->withSession([SocietyContext::SESSION_KEY => $society->id])
            ->post('/society-members', $second + ['role' => 'admin'])->assertRedirect('/directory');
        $this->assertDatabaseHas('users', ['email' => 'second@test.example', 'role' => 'admin', 'society_id' => $society->id]);
    }

    public function test_staff_can_publish_notices_and_update_complaints_but_not_bill(): void
    {
        $society = $this->society();
        $staff = $this->user($society, User::ROLE_STAFF);
        $resident = $this->user($society, User::ROLE_RESIDENT);

        $this->actingAs($staff)->post('/notices', ['title' => 'Water cut', 'category' => 'maintenance', 'priority' => 'urgent', 'content' => 'Tank cleaning.'])
            ->assertRedirect('/notices');
        $this->assertDatabaseHas('notices', ['title' => 'Water cut', 'society_id' => $society->id]);

        $this->actingAs($resident)->post('/complaints', ['category' => 'plumbing', 'priority' => 'high', 'subject' => 'Leak', 'description' => 'Bathroom leak.'])
            ->assertRedirect('/complaints');
        $complaintId = DB::table('complaints')->value('id');

        $this->actingAs($staff)->patch("/complaints/{$complaintId}", ['status' => 'in_progress', 'note' => 'Plumber booked.'])->assertRedirect();
        $this->assertDatabaseHas('complaints', ['id' => $complaintId, 'status' => 'in_progress']);
        $this->assertSame(2, DB::table('complaint_logs')->where('complaint_id', $complaintId)->count());

        $this->actingAs($staff)->get('/billing')->assertForbidden();
        $this->actingAs($staff)->post('/bills/generate', ['month' => '2026-10', 'due_date' => '2026-10-15'])->assertForbidden();
        $this->actingAs($staff)->get('/tenants')->assertForbidden();
    }

    public function test_residents_cannot_publish_notices_or_update_complaints(): void
    {
        $society = $this->society();
        $resident = $this->user($society, User::ROLE_RESIDENT);

        $this->actingAs($resident)->post('/notices', ['title' => 'Hi', 'category' => 'general', 'priority' => 'normal', 'content' => 'x'])->assertForbidden();
        $this->actingAs($resident)->post('/complaints', ['category' => 'lift', 'priority' => 'low', 'subject' => 'Lift', 'description' => 'Stuck.']);
        $complaintId = DB::table('complaints')->value('id');
        $this->actingAs($resident)->patch("/complaints/{$complaintId}", ['status' => 'closed'])->assertForbidden();
        $this->actingAs($resident)->get('/directory')->assertForbidden();
        $this->actingAs($resident)->get('/activity')->assertForbidden();
    }

    public function test_one_society_cannot_see_or_change_another_societys_records(): void
    {
        $lotus = $this->society('Lotus Orchid');
        $rival = $this->society('Rival Heights');

        $lotusAdmin = $this->user($lotus, User::ROLE_ADMIN);
        $rivalResident = $this->user($rival, User::ROLE_RESIDENT, ['name' => 'Rival Resident']);
        $rivalFlat = $this->flat($rival, $rivalResident, 'Z', '999');
        $rivalBill = $this->bill($rivalFlat, '2026-10', Bill::STATUS_PENDING_REVIEW);
        DB::table('notices')->insert(['society_id' => $rival->id, 'title' => 'Rival secret notice', 'category' => 'general', 'priority' => 'normal', 'content' => 'x', 'published_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $complaintId = DB::table('complaints')->insertGetId(['society_id' => $rival->id, 'user_id' => $rivalResident->id, 'category' => 'lift', 'priority' => 'low', 'subject' => 'Rival complaint', 'description' => 'x', 'status' => 'submitted', 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($lotusAdmin);
        $this->get('/directory')->assertOk()->assertDontSee('Rival Resident')->assertDontSee('Z-999');
        $this->get('/billing')->assertOk()->assertDontSee($rivalBill->bill_number);
        $this->get('/notices')->assertOk()->assertDontSee('Rival secret notice');
        $this->get('/complaints')->assertOk()->assertDontSee('Rival complaint');
        $this->get('/billing?resident='.$rivalResident->id)->assertNotFound();

        $this->get("/bills/{$rivalBill->id}/pdf")->assertNotFound();
        $this->patch("/bills/{$rivalBill->id}/review", ['decision' => 'approve'])->assertNotFound();
        $this->patch("/complaints/{$complaintId}", ['status' => 'closed'])->assertNotFound();
        $this->post('/bills/generate-flat', ['flat_id' => $rivalFlat->id, 'month' => '2026-11', 'due_date' => '2026-11-15'])
            ->assertSessionHasErrors('flat_id');

        $this->assertSame(Bill::STATUS_PENDING_REVIEW, $this->fresh($rivalBill)->status);
        $this->assertDatabaseHas('complaints', ['id' => $complaintId, 'status' => 'submitted']);
        $this->assertSame(1, DB::table('bills')->count());
    }

    public function test_activity_log_is_scoped_for_society_managers(): void
    {
        $lotus = $this->society('Lotus Orchid');
        $rival = $this->society('Rival Heights');
        DB::table('activity_logs')->insert([
            ['society_id' => $lotus->id, 'action' => 'notice.published', 'description' => 'Lotus event here', 'created_at' => now()],
            ['society_id' => $rival->id, 'action' => 'notice.published', 'description' => 'Rival event here', 'created_at' => now()],
        ]);

        $this->actingAs($this->user($lotus, User::ROLE_ADMIN))->get('/activity')
            ->assertOk()->assertSee('Lotus event here')->assertDontSee('Rival event here');
        $this->actingAs($this->superAdmin())->get('/activity')
            ->assertOk()->assertSee('Lotus event here')->assertSee('Rival event here');
    }
}
