<?php

namespace Tests\Feature\SupportTickets;

use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use App\Models\Customer;
use App\Models\SupportTicket;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SupportTicketPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUE = [
        'subject' => 'Delivery question',
        'description' => 'The customer asked for an update on the delivery.',
    ];

    public function test_tickets_get_unique_numbers_and_belong_to_a_customer(): void
    {
        $customer = Customer::factory()->create();
        $first = $customer->supportTickets()->create(self::ISSUE)->refresh();
        $second = $customer->supportTickets()->create(self::ISSUE)->refresh();

        $this->assertMatchesRegularExpression('/^TKT-[0-9A-HJKMNP-TV-Z]{26}$/', $first->ticket_number);
        $this->assertNotSame($first->ticket_number, $second->ticket_number);
        $this->assertSame(SupportTicketStatus::Open, $first->status);
        $this->assertSame(SupportTicketPriority::Normal, $first->priority);
        $this->assertNull($first->resolved_at);
        $this->assertTrue($first->customer->is($customer));
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $customer->supportTickets()->pluck('id')->all());
    }

    public function test_ticket_casts_priority_status_and_resolution_time(): void
    {
        $customer = Customer::factory()->create();
        $ticket = $customer->supportTickets()->create([...self::ISSUE, 'priority' => SupportTicketPriority::High]);
        $ticket->status = SupportTicketStatus::Resolved;
        $ticket->resolved_at = CarbonImmutable::parse('2030-01-15 10:30:00', 'UTC');
        $ticket->save();
        $ticket->refresh();

        $this->assertSame(SupportTicketStatus::Resolved, $ticket->status);
        $this->assertSame(SupportTicketPriority::High, $ticket->priority);
        $this->assertInstanceOf(CarbonImmutable::class, $ticket->resolved_at);
        $this->assertSame('2030-01-15T10:30:00+00:00', $ticket->resolved_at->toIso8601String());
    }

    public function test_database_rejects_duplicate_ticket_numbers(): void
    {
        $customer = Customer::factory()->create();
        $ticket = $customer->supportTickets()->create(self::ISSUE);

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('support_tickets')->insert([
            ...self::ISSUE,
            'customer_id' => $customer->id,
            'ticket_number' => $ticket->ticket_number,
        ]);
    }

    public function test_database_rejects_a_ticket_for_a_missing_customer(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');

        SupportTicket::create([...self::ISSUE, 'customer_id' => 999]);
    }

    public function test_database_prevents_deleting_a_customer_with_tickets(): void
    {
        $customer = Customer::factory()->create();
        $customer->supportTickets()->create(self::ISSUE);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/foreign key/i');

        $customer->delete();
    }
}
