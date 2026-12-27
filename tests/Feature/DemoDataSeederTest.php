<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\SupportTicketEntry;
use App\Models\User;
use App\Services\OrderService;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_counts_and_riyadh_week_boundary(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-28 09:00:00 UTC'));
        $this->seed(DemoDataSeeder::class);
        $this->assertDatabaseCount('customers', 50);
        $this->assertSame(10, Customer::doesntHave('orders')->count());
        $this->assertDatabaseCount('orders', 200);
        $this->assertSame(100, Order::whereNotNull('delivered_at')->count());
        $this->assertSame(20, Order::where('status', 'cancelled')->count());
        $orders = app(OrderService::class);
        $this->assertSame(40, $orders->paginate('all', 1)->total());
        $this->assertSame(12, $orders->paginate('this_week', 1)->total());
        $this->assertSame(12, Order::where('created_at', '>=', '2026-12-27 21:00:00')->count());
        $this->assertDatabaseCount('support_tickets', 80);
        $this->assertSame(150, SupportTicketEntry::where('type', 'comment')->count());
        $this->assertSame(50, SupportTicketEntry::where('type', 'resolution')->count());
        $this->assertSame(45, SupportTicket::where('status', 'resolved')->count());
        $this->assertSame(12, SupportTicket::where('priority', 'high')->whereNull('resolved_at')->count());
        $this->assertSame(2, SupportTicket::where('status', 'open')->whereHas('entries', fn ($q) => $q->where('type', 'resolution'))->count());
        $this->assertSame(3, SupportTicket::whereHas('entries', fn ($q) => $q->where('type', 'resolution'), '=', 2)->count());
        $this->assertSame(0, SupportTicketEntry::where('created_at', '>', now())->count());
        $this->assertSame(0, Order::whereColumn('created_at', '>=', 'expected_delivery_at')->count());
        $this->assertSame(0, SupportTicket::whereNotNull('resolved_at')->whereDoesntHave('entries', fn ($q) => $q
            ->where('type', 'resolution')->whereColumn('support_ticket_entries.created_at', 'support_tickets.resolved_at'))->count());
    }

    public function test_repeated_run_preserves_existing_and_edited_records(): void
    {
        $user = User::factory()->create();
        $customer = Customer::create(['name' => 'Existing']);
        $this->seed(DemoDataSeeder::class);
        $order = Order::firstOrFail();
        $order->update(['expected_delivery_at' => now()->addMonth()]);
        $before = $order->fresh()->toArray();
        $this->travel(2)->days();
        $this->seed(DemoDataSeeder::class);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('customers', 51);
        $this->assertDatabaseCount('orders', 200);
        $this->assertDatabaseCount('support_tickets', 80);
        $this->assertDatabaseCount('support_ticket_entries', 200);
        $this->assertSame('Existing', $customer->refresh()->name);
        $this->assertFalse($customer->orders()->exists());
        $this->assertFalse(SupportTicketEntry::where('user_id', $user->id)->exists());
        $this->assertSame($before, $order->fresh()->toArray());
    }
}
