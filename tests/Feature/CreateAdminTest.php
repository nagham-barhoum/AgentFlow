<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_first_admin_with_a_hashed_password(): void
    {
        $staff = User::factory()->create();

        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Admin User')
            ->expectsQuestion('Email', 'ADMIN@example.com')
            ->expectsQuestion('Password', 'Example-password-123')
            ->expectsQuestion('Confirm password', 'Example-password-123')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'admin@example.com')->sole();

        $this->assertSame('Admin User', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('Example-password-123', $admin->password));
        $this->assertSame(UserRole::Staff, $staff->refresh()->role);
    }

    public function test_it_refuses_to_create_a_second_admin(): void
    {
        User::factory()->create(['role' => UserRole::Admin]);

        $this->artisan('app:create-admin')
            ->expectsOutput('An administrator already exists.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_it_does_not_promote_an_existing_user_with_the_same_email(): void
    {
        $staff = User::factory()->create();

        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Admin User')
            ->expectsQuestion('Email', $staff->email)
            ->expectsQuestion('Password', 'Example-password-123')
            ->expectsQuestion('Confirm password', 'Example-password-123')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame(UserRole::Staff, $staff->refresh()->role);
    }

    public function test_it_requires_matching_passwords(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Admin User')
            ->expectsQuestion('Email', 'admin@example.com')
            ->expectsQuestion('Password', 'Example-password-123')
            ->expectsQuestion('Confirm password', 'Different-password-123')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }
}
