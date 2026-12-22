<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrderPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_pages_require_sign_in(): void
    {
        $order = Customer::factory()->create()->orders()->create(['expected_delivery_at' => '2030-01-09 12:00:00']);

        $this->get(route('orders.index'))->assertRedirectToRoute('login');
        $this->get(route('orders.create'))->assertRedirectToRoute('login');
        $this->get(route('orders.show', $order))->assertRedirectToRoute('login');
    }

    public function test_order_list_shows_the_selected_overdue_filter(): void
    {
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $customer = Customer::factory()->create();
        $customer->orders()->create(['expected_delivery_at' => '2030-01-06 20:59:59']);
        $overdue = $customer->orders()->create(['expected_delivery_at' => '2030-01-06 21:00:00']);
        $customer->orders()->create(['expected_delivery_at' => '2030-01-10 12:00:00']);

        $pageResponse = $this->actingAs(User::factory()->create())
            ->get(route('orders.index', ['overdue' => 'this_week']))
            ->assertInertia(fn (Assert $page) => $page->component('orders/index')
                ->where('overdue', 'this_week')
                ->has('orders.data', 1)
                ->where('orders.data.0.id', $overdue->id)
                ->where('orders.data.0.expected_delivery_at', '2030-01-07T00:00:00+03:00'));

        $this->get(route('orders.index', ['overdue' => 'all']), [
            'Accept' => 'text/html, application/xhtml+xml',
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) $pageResponse->viewData('page')['version'],
            'X-Requested-With' => 'XMLHttpRequest',
        ])->assertOk()->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'orders/index')
            ->assertJsonPath('props.overdue', 'all')
            ->assertJsonCount(2, 'props.orders.data');
    }

    public function test_create_page_lists_customers_and_form_redirects_to_new_order(): void
    {
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $customer = Customer::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('orders.create'))
            ->assertInertia(fn (Assert $page) => $page->component('orders/create')
                ->where('customers.0', ['id' => $customer->id, 'name' => $customer->name]));

        $response = $this->from(route('orders.create'))->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'expected_delivery_at' => '2030-01-09T15:15',
        ]);
        $order = Order::query()->sole();

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('Order created.'))
            ->assertRedirectToRoute('orders.show', $order);
        $this->assertSame(OrderStatus::Pending, $order->status);

        $this->from(route('orders.create'))->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'expected_delivery_at' => '2030-01-09T15:00',
        ])->assertSessionHasErrors('expected_delivery_at')->assertRedirectToRoute('orders.create');
    }

    public function test_order_details_offer_only_actions_allowed_for_the_current_status_and_role(): void
    {
        $this->withoutVite();
        $order = Customer::factory()->create()->orders()->create(['expected_delivery_at' => '2030-01-09 14:00:00']);
        $staff = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $url = route('orders.show', $order);
        $this->actingAs($staff)->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('orders/show')
            ->where('nextStatus', 'processing')
            ->where('canCancel', true));

        $this->patch(route('orders.status.update', $order), ['status' => 'processing'], ['X-Inertia' => 'true'])
            ->assertStatus(303)->assertRedirect($url)->assertSessionHas('status', __('Order status updated.'));

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'processing')
            ->where('nextStatus', 'shipped')
            ->where('canCancel', false));

        $this->actingAs($admin)->get($url)->assertInertia(fn (Assert $page) => $page->where('canCancel', true));
        $this->patch(route('orders.status.update', $order), ['status' => 'cancelled'], ['X-Inertia' => 'true'])
            ->assertStatus(303)->assertRedirect($url)->assertSessionHas('status', __('Order cancelled.'));

        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('order.status', 'cancelled')
            ->where('nextStatus', null)
            ->where('canCancel', false));
    }
}
