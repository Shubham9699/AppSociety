<?php

namespace Tests\Feature;

use App\Models\Society;
use App\Models\User;
use App\Services\SocietyContext;

class AuthAndRegistrationTest extends PortalTestCase
{
    public function test_login_page_loads_and_guests_are_sent_to_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_user_can_sign_in_and_reach_dashboard(): void
    {
        $society = $this->society();
        $admin = $this->user($society, User::ROLE_ADMIN);

        $this->post('/login', ['email' => $admin->email, 'password' => 'Secret@123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->get('/dashboard')->assertOk()->assertSee($society->name);
        $this->assertDatabaseHas('activity_logs', ['action' => 'login.success', 'user_id' => $admin->id]);
    }

    public function test_wrong_password_is_rejected_and_logged_without_the_password(): void
    {
        $admin = $this->user($this->society(), User::ROLE_ADMIN);

        $this->post('/login', ['email' => $admin->email, 'password' => 'not-the-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'login.failed']);
        $this->assertStringNotContainsString('not-the-password', (string) \DB::table('activity_logs')->value('properties'));
    }

    public function test_repeated_failures_are_blocked(): void
    {
        $admin = $this->user($this->society(), User::ROLE_ADMIN);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $admin->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => $admin->email, 'password' => 'Secret@123'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['action' => 'login.blocked']);
    }

    public function test_public_resident_signup_is_disabled(): void
    {
        $this->get('/register')->assertRedirect('/login');
        $this->post('/register', ['name' => 'X', 'email' => 'x@test.example', 'password' => 'Secret@123'])->assertRedirect('/login');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_society_registration_creates_pending_society_and_admin_who_cannot_sign_in_until_approved(): void
    {
        $this->post('/register-society', [
            'society_name' => 'Green Meadows', 'address' => '22 Lake Road', 'city' => 'Thane', 'state' => 'Maharashtra',
            'pincode' => '400601', 'admin_name' => 'Neha Joshi', 'admin_email' => 'neha@test.example',
            'admin_phone' => '9811111111', 'password' => 'Secret@123', 'password_confirmation' => 'Secret@123',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('societies', ['name' => 'Green Meadows', 'status' => 'pending']);
        $this->assertDatabaseHas('users', ['email' => 'neha@test.example', 'role' => 'admin', 'status' => 'pending']);

        $this->post('/login', ['email' => 'neha@test.example', 'password' => 'Secret@123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Super Admin approves; the first Admin is activated with the society.
        $society = Society::where('name', 'Green Meadows')->first();
        $super = $this->superAdmin();
        $this->actingAs($super)->patch("/super-admin/societies/{$society->id}/status", ['status' => 'active'])->assertRedirect();
        $this->assertDatabaseHas('societies', ['id' => $society->id, 'status' => 'active', 'approved_by' => $super->id]);
        $this->assertDatabaseHas('users', ['email' => 'neha@test.example', 'status' => 'active']);

        $this->post('/logout');
        $this->post('/login', ['email' => 'neha@test.example', 'password' => 'Secret@123'])->assertRedirect('/dashboard');
    }

    public function test_members_of_a_suspended_society_cannot_sign_in(): void
    {
        $society = $this->society('Paused CHS', Society::STATUS_SUSPENDED);
        $admin = $this->user($society, User::ROLE_ADMIN);

        $this->post('/login', ['email' => $admin->email, 'password' => 'Secret@123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_only_super_admin_can_approve_or_open_workspaces(): void
    {
        $society = $this->society();
        $other = $this->society('Other CHS', Society::STATUS_PENDING);
        $admin = $this->user($society, User::ROLE_ADMIN);

        $this->actingAs($admin)->patch("/super-admin/societies/{$other->id}/status", ['status' => 'active'])->assertForbidden();
        $this->actingAs($admin)->post("/super-admin/societies/{$other->id}/workspace")->assertForbidden();
        $this->assertDatabaseHas('societies', ['id' => $other->id, 'status' => 'pending']);
    }

    public function test_super_admin_workspace_switching_keeps_platform_role_and_is_logged(): void
    {
        $society = $this->society();
        $pending = $this->society('Pending CHS', Society::STATUS_PENDING);
        $super = $this->superAdmin();

        // No workspace: platform dashboard, and society pages are closed.
        $this->actingAs($super)->get('/dashboard')->assertOk()->assertSee('Platform overview');
        $this->actingAs($super)->get('/directory')->assertRedirect('/dashboard');

        // A pending society cannot be opened.
        $this->actingAs($super)->post("/super-admin/societies/{$pending->id}/workspace")->assertSessionHas('error');

        $this->actingAs($super)->post("/super-admin/societies/{$society->id}/workspace")
            ->assertRedirect('/dashboard')->assertSessionHas(SocietyContext::SESSION_KEY, $society->id);
        $this->get('/directory')->assertOk()->assertSee('Add society admin');
        $this->assertSame(User::ROLE_SUPER_ADMIN, $super->fresh()->role);

        $this->delete('/super-admin/workspace')->assertRedirect('/dashboard')->assertSessionMissing(SocietyContext::SESSION_KEY);
        $this->assertDatabaseHas('activity_logs', ['action' => 'workspace.opened', 'society_id' => $society->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'workspace.left', 'society_id' => $society->id]);
    }
}
