<?php

namespace Tests\Feature\SupportTickets;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\SupportTicket;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SupportTicketPagesTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUE = [
        'subject' => 'Delivery question',
        'description' => 'The customer asked for a delivery update.',
    ];

    public function test_ticket_pages_require_sign_in(): void
    {
        $ticket = Customer::factory()->create()->supportTickets()->create(self::ISSUE);

        $this->get(route('support-tickets.index'))->assertRedirectToRoute('login');
        $this->get(route('support-tickets.create'))->assertRedirectToRoute('login');
        $this->get(route('support-tickets.show', $ticket))->assertRedirectToRoute('login');
    }

    public function test_staff_can_open_the_paginated_ticket_list(): void
    {
        $this->withoutVite();
        $customer = Customer::factory()->create();

        $oldest = $customer->supportTickets()->create(self::ISSUE);
        for ($count = 0; $count < 15; $count++) {
            $customer->supportTickets()->create(self::ISSUE);
        }

        $this->actingAs(User::factory()->create())
            ->get(route('support-tickets.index', ['page' => 2]))
            ->assertInertia(fn (Assert $page) => $page->component('support-tickets/index')
                ->where('tickets.current_page', 2)
                ->where('tickets.last_page', 2)
                ->has('tickets.data', 1)
                ->where('tickets.data.0.id', $oldest->id)
                ->where('tickets.data.0.customer.name', $customer->name)
                ->missing('tickets.data.0.description'));
    }

    public function test_staff_can_create_a_ticket_through_the_web_form(): void
    {
        $this->withoutVite();
        $customer = Customer::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->get(route('support-tickets.create'))
            ->assertInertia(fn (Assert $page) => $page->component('support-tickets/create')
                ->where('customers.0', ['id' => $customer->id, 'name' => $customer->name]));

        $this->from(route('support-tickets.create'))
            ->post(route('support-tickets.store'), [...self::ISSUE, 'customer_id' => 999])
            ->assertSessionHasErrors('customer_id')
            ->assertRedirectToRoute('support-tickets.create');

        $response = $this->post(route('support-tickets.store'), [
            ...self::ISSUE,
            'customer_id' => (string) $customer->id,
            'priority' => 'high',
        ]);
        $ticket = SupportTicket::query()->sole();

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('status', __('Ticket created.'))
            ->assertRedirectToRoute('support-tickets.show', $ticket);

        $this->get(route('support-tickets.show', $ticket))
            ->assertInertia(fn (Assert $page) => $page->component('support-tickets/show')
                ->where('ticket.description', self::ISSUE['description'])
                ->where('ticket.priority', 'high')
                ->where('nextStatus', 'in_progress'));
    }

    public function test_web_status_forms_redirect_to_details_and_offer_reopening_for_resolved_tickets(): void
    {
        $this->withoutVite();
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $ticket = Customer::factory()->create()->supportTickets()->create(self::ISSUE);
        $details = route('support-tickets.show', $ticket);
        $statusRoute = route('support-tickets.status.update', $ticket);
        $inertia = ['X-Inertia' => 'true'];

        $this->actingAs(User::factory()->create());

        $this->patch($statusRoute, ['status' => 'in_progress'], $inertia)
            ->assertStatus(303)->assertRedirect($details);

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $this->patch($statusRoute, ['status' => 'resolved', 'resolution' => 'Fixed'], $inertia)
            ->assertStatus(303)->assertRedirect($details)->assertSessionHas('status', __('Ticket resolved.'));

        $this->get($details)->assertInertia(fn (Assert $page) => $page
            ->where('ticket.status', 'resolved')
            ->where('ticket.resolved_at', '2030-01-09T12:00:00+00:00')
            ->where('nextStatus', 'open'));

        $this->patch($statusRoute, ['status' => 'open'], $inertia)
            ->assertStatus(303)->assertRedirect($details)->assertSessionHas('status', __('Ticket reopened.'));

        $this->get($details)->assertInertia(fn (Assert $page) => $page
            ->where('ticket.status', 'open')
            ->where('entries.0.body', 'Fixed')
            ->where('ticket.resolved_at', null)
            ->where('nextStatus', 'in_progress'));
    }
}
