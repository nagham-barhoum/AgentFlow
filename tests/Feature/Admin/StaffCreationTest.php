<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StaffCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_or_submit_the_form(): void
    {
        $this->get(route('admin.staff.create'))->assertRedirectToRoute('login');
        $this->post(route('admin.staff.store'))->assertRedirectToRoute('login');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_staff_cannot_open_or_submit_the_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.staff.create'))->assertForbidden();
        $this->post(route('admin.staff.store'))->assertForbidden();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_can_open_the_staff_creation_form(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->get(route('admin.staff.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/staff/create')
                ->where('auth.canCreateStaff', true));
    }

    public function test_admin_creates_staff_with_a_hashed_password_and_server_assigned_role(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'name' => 'New Employee',
            'email' => 'EMPLOYEE@example.com',
            'password' => 'Example-password-123',
            'role' => UserRole::Admin->value,
        ])->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('Staff account created.'))
            ->assertRedirectToRoute('admin.staff.create');

        $staff = User::query()->where('email', 'employee@example.com')->sole();

        $this->assertSame('New Employee', $staff->name);
        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue(Hash::check('Example-password-123', $staff->password));
        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'));
        $this->post(route('login'), [
            'email' => $staff->email,
            'password' => 'Example-password-123',
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($staff);
    }

    public function test_admin_cannot_create_an_account_with_an_existing_email_or_invalid_fields(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->post(route('admin.staff.store'), [
            'email' => strtoupper($admin->email),
            'password' => 'short',
        ])->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 1);
    }
}
