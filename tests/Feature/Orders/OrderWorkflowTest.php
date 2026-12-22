<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_routes_require_a_session(): void
    {
        $order = $this->orderDueAt('2030-01-09 12:00:00');

        $this->getJson(route('orders.index'))->assertUnauthorized();
        $this->postJson(route('orders.store'))->assertUnauthorized();
        $this->patchJson(route('orders.status.update', $order), ['status' => 'cancelled'])->assertUnauthorized();
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
    }

    public function test_staff_creates_a_pending_order_using_riyadh_time(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $customer = Customer::factory()->create();

        $response = $this->actingAs(User::factory()->create())->postJson(route('orders.store'), [
            'customer_id' => $customer->id,
            'expected_delivery_at' => '2030-01-09T15:15',
            'status' => 'delivered',
            'delivered_at' => '2030-01-09T15:10',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.expected_delivery_at', '2030-01-09T15:15:00+03:00')
            ->assertJsonPath('data.delivered_at', null);

        $this->assertDatabaseHas('orders', [
            'id' => $response->json('data.id'),
            'expected_delivery_at' => '2030-01-09 12:15:00',
        ]);
    }

    public function test_creation_validates_the_customer_date_format_and_future_deadline(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $this->actingAs(User::factory()->create());

        $this->postJson(route('orders.store'), [
            'customer_id' => 999,
            'expected_delivery_at' => '2030-01-09T16:00+03:00',
        ])->assertUnprocessable()->assertJsonValidationErrors(['customer_id', 'expected_delivery_at']);

        $this->postJson(route('orders.store'), [
            'customer_id' => Customer::factory()->create()->id,
            'expected_delivery_at' => '2030-01-09T15:00',
        ])->assertUnprocessable()->assertJsonValidationErrors('expected_delivery_at');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_advances_in_sequence_and_delivery_uses_server_time(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $order = $this->orderDueAt('2030-01-09 14:00:00');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs(User::factory()->create());
        $url = route('orders.status.update', $order);

        foreach (['invalid', 'delivered'] as $status) {
            $this->patchJson($url, ['status' => $status])->assertUnprocessable()->assertJsonValidationErrors('status');
        }

        foreach (['processing', 'shipped', 'delivered'] as $status) {
            $this->patchJson($url, ['status' => $status, 'delivered_at' => '2000-01-01T10:00'])
                ->assertOk()->assertJsonPath('data.status', $status);
        }

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'delivered', 'delivered_at' => '2030-01-09 12:00:00']);
        $this->actingAs($admin)->patchJson($url, ['status' => 'cancelled'])->assertUnprocessable();
        $this->assertSame(OrderStatus::Delivered, $order->refresh()->status);
    }

    public function test_staff_can_cancel_pending_orders_and_only_admin_can_cancel_later_active_orders(): void
    {
        $pending = $this->orderDueAt('2030-01-09 14:00:00');
        $processing = $this->orderDueAt('2030-01-09 14:00:00', OrderStatus::Processing);
        $shipped = $this->orderDueAt('2030-01-09 14:00:00', OrderStatus::Shipped);
        $this->actingAs(User::factory()->create());

        $this->patchJson(route('orders.status.update', $pending), ['status' => 'cancelled'])
            ->assertOk()->assertJsonPath('data.delivered_at', null);
        $this->patchJson(route('orders.status.update', $pending), ['status' => 'processing'])->assertUnprocessable();

        foreach ([$processing, $shipped] as $order) {
            $this->patchJson(route('orders.status.update', $order), ['status' => 'cancelled'])->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        foreach ([$processing, $shipped] as $order) {
            $this->patchJson(route('orders.status.update', $order), ['status' => 'cancelled'])
                ->assertOk()->assertJsonPath('data.status', 'cancelled');
        }
    }

    public function test_stale_pending_order_cannot_overwrite_a_status_change(): void
    {
        $order = $this->orderDueAt('2030-01-09 14:00:00');
        $staff = User::factory()->create();
        $this->actingAs($staff)->patchJson(route('orders.status.update', $order), ['status' => 'processing'])->assertOk();

        try {
            app(OrderService::class)->changeStatus($order, OrderStatus::Cancelled, $staff);
            $this->fail('A stale order should cause a conflict.');
        } catch (ConflictHttpException) {
            $this->assertSame(OrderStatus::Processing, $order->refresh()->status);
        }
    }

    public function test_overdue_filters_use_active_statuses_and_the_riyadh_week_boundary(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $this->actingAs(User::factory()->create());

        $earlierWeek = $this->orderDueAt('2030-01-06 20:59:59');
        $firstInWeek = $this->orderDueAt('2030-01-06 21:00:00', OrderStatus::Processing);
        $latestOverdue = $this->orderDueAt('2030-01-09 11:59:59', OrderStatus::Shipped);
        $dueNow = $this->orderDueAt('2030-01-09 12:00:00');
        $this->orderDueAt('2030-01-13 21:00:00');
        $delivered = $this->orderDueAt('2030-01-08 12:00:00', OrderStatus::Delivered);
        $cancelled = $this->orderDueAt('2030-01-08 12:00:00', OrderStatus::Cancelled);

        $all = $this->getJson(route('orders.index', ['overdue' => 'all']))->assertOk();
        $week = $this->getJson(route('orders.index', ['overdue' => 'this_week']))->assertOk();

        $this->assertSame([$earlierWeek->id, $firstInWeek->id, $latestOverdue->id], array_column($all->json('data'), 'id'));
        $this->assertSame([$firstInWeek->id, $latestOverdue->id], array_column($week->json('data'), 'id'));

        $unfiltered = $this->getJson(route('orders.index'))->assertOk();
        $overdueFlags = array_column($unfiltered->json('data'), 'is_overdue', 'id');
        $this->assertTrue($overdueFlags[$latestOverdue->id]);
        $this->assertFalse($overdueFlags[$dueNow->id]);
        $this->assertFalse($overdueFlags[$delivered->id]);
        $this->assertFalse($overdueFlags[$cancelled->id]);

        $this->getJson(route('orders.index', ['overdue' => 'invalid']))->assertUnprocessable()->assertJsonValidationErrors('overdue');
    }

    private function orderDueAt(string $deadline, OrderStatus $status = OrderStatus::Pending): Order
    {
        $order = Customer::factory()->create()->orders()->make(['expected_delivery_at' => $deadline]);
        $order->status = $status;
        $order->save();

        return $order;
    }
}
