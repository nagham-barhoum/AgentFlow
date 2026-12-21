<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OrderPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_get_distinct_numbers_and_belong_to_one_customer(): void
    {
        $customer = Customer::factory()->create();
        $deadline = CarbonImmutable::parse('2030-01-15 10:30:00', 'UTC');
        $first = $customer->orders()->create(['expected_delivery_at' => $deadline])->refresh();
        $second = $customer->orders()->create(['expected_delivery_at' => $deadline])->refresh();

        $this->assertMatchesRegularExpression('/^ORD-[0-9A-HJKMNP-TV-Z]{26}$/', $first->order_number);
        $this->assertNotSame($first->order_number, $second->order_number);
        $this->assertSame(OrderStatus::Pending, $first->status);
        $this->assertInstanceOf(CarbonImmutable::class, $first->expected_delivery_at);
        $this->assertSame('2030-01-15T10:30:00+00:00', $first->expected_delivery_at->toIso8601String());
        $this->assertNull($first->delivered_at);
        $this->assertTrue($first->customer->is($customer));
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $customer->orders()->pluck('id')->all());
    }

    public function test_delivered_status_and_timestamp_are_cast_when_loaded(): void
    {
        $order = Customer::factory()->create()->orders()->create(['expected_delivery_at' => '2030-01-15 10:30:00']);
        $order->status = OrderStatus::Delivered;
        $order->delivered_at = CarbonImmutable::parse('2030-01-15 10:00:00', 'UTC');
        $order->save();
        $order->refresh();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'delivered']);
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame('2030-01-15T10:00:00+00:00', $order->delivered_at->toIso8601String());
    }

    public function test_database_rejects_duplicate_order_numbers(): void
    {
        $customer = Customer::factory()->create();
        $order = $customer->orders()->create(['expected_delivery_at' => '2030-01-15 10:30:00']);

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('orders')->insert([
            'customer_id' => $customer->id,
            'order_number' => $order->order_number,
            'expected_delivery_at' => '2030-01-16 10:30:00',
        ]);
    }

    public function test_database_rejects_orders_for_unknown_customers(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');

        Order::create(['customer_id' => 999, 'expected_delivery_at' => '2030-01-15 10:30:00']);
    }

    public function test_database_prevents_deleting_a_customer_with_orders(): void
    {
        $customer = Customer::factory()->create();
        $customer->orders()->create(['expected_delivery_at' => '2030-01-15 10:30:00']);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');

        $customer->delete();
    }
}
