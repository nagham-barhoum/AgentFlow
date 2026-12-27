<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_matches_demo_orders_and_ticket_history(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-28 09:00:00 UTC'));
        $this->seed(DemoDataSeeder::class);
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->component('dashboard')
                ->where('summary.customers', 50)
                ->where('summary.newCustomers', 10)
                ->where('summary.orders', 200)
                ->where('summary.newOrders', 12)
                ->where('summary.overdue', 40)
                ->where('summary.overdueWeek', 12)
                ->where('summary.unresolved', 35)
                ->where('summary.priorities.high', 12)
                ->where('summary.resolved', 45)
                ->where('summary.averageHours', 8)
                ->where('summary.orderStatuses.delivered', 100)
                ->has('summary.lateOrders', 5)
                ->has('summary.urgentTickets', 5));
    }

    public function test_empty_dashboard_has_no_average(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('summary.averageHours', null)
                ->where('summary.orders', 0)->where('summary.priorities.high', 0)
                ->has('summary.lateOrders', 0)->has('summary.urgentTickets', 0));
    }

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }
}
