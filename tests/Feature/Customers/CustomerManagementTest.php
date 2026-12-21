<?php

namespace Tests\Feature\Customers;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_view_or_change_customers(): void
    {
        $customer = Customer::factory()->create();

        $this->get(route('customers.index'))->assertRedirectToRoute('login');
        $this->get(route('customers.create'))->assertRedirectToRoute('login');
        $this->get(route('customers.show', $customer))->assertRedirectToRoute('login');
        $this->get(route('customers.edit', $customer))->assertRedirectToRoute('login');
        $this->post(route('customers.store'), ['name' => 'New customer'])->assertRedirectToRoute('login');
        $this->put(route('customers.update', $customer), ['name' => 'Changed'])->assertRedirectToRoute('login');
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => $customer->name]);
    }

    public function test_staff_and_admin_can_share_customer_records(): void
    {
        $this->withoutVite();
        $staff = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($staff)->get(route('customers.create'))
            ->assertInertia(fn (Assert $page) => $page->component('customers/form'));

        $this->post(route('customers.store'), [
            'name' => 'New customer',
            'email' => 'office@example.com',
            'phone' => '00966 50 123 4567',
        ])->assertSessionHasNoErrors();

        $customer = Customer::query()->sole();

        $this->actingAs($admin)->get(route('customers.edit', $customer))
            ->assertInertia(fn (Assert $page) => $page->component('customers/form')->where('customer.id', $customer->id));

        $this->put(route('customers.update', $customer), [
            'name' => 'Updated customer',
            'email' => '',
            'phone' => '',
        ])->assertSessionHasNoErrors()->assertRedirectToRoute('customers.show', $customer);

        $this->actingAs($staff)->get(route('customers.show', $customer))
            ->assertInertia(fn (Assert $page) => $page->component('customers/show')
                ->where('customer.name', 'Updated customer')
                ->where('customer.email', null)
                ->where('customer.phone', null));
    }

    public function test_customer_input_is_validated_for_creation_and_update(): void
    {
        $customer = Customer::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->post(route('customers.store'), [
            'name' => str_repeat('a', 151),
            'email' => 'invalid',
            'phone' => str_repeat('0', 33),
        ])->assertSessionHasErrors(['name', 'email', 'phone']);

        $this->put(route('customers.update', $customer), ['name' => ''])
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => $customer->name]);
    }

    public function test_staff_can_search_all_contact_fields_and_wildcards_are_literal(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
        $expected = Customer::factory()->create([
            'name' => 'Salma 100% Agency',
            'email' => 'office@example.com',
            'phone' => '+966 50 765 4321',
        ]);
        Customer::factory()->create(['name' => 'Other customer', 'email' => null, 'phone' => null]);

        foreach (['SALMA', 'office@', '765 4321', '%'] as $search) {
            $this->get(route('customers.index', ['search' => $search]))
                ->assertInertia(fn (Assert $page) => $page->component('customers/index')
                    ->where('search', $search)
                    ->has('customers.data', 1)
                    ->where('customers.data.0.id', $expected->id));
        }
    }

    public function test_staff_can_page_through_search_results(): void
    {
        $this->withoutVite();
        Customer::factory()->count(16)->create(['name' => 'Acme account']);
        Customer::factory()->create(['name' => 'Unrelated', 'email' => null, 'phone' => null]);
        $this->actingAs(User::factory()->create());

        $this->get(route('customers.index', ['search' => 'Acme', 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('customers.total', 16)
                ->where('customers.current_page', 2)
                ->where('customers.prev_page_url', route('customers.index', ['search' => 'Acme', 'page' => 1]))
                ->has('customers.data', 1));
    }
}
