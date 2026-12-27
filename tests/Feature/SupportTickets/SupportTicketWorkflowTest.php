<?php

namespace Tests\Feature\SupportTickets;

use App\Enums\SupportTicketStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\SupportTicketService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

class SupportTicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const ISSUE = [
        'subject' => 'Delivery question',
        'description' => 'The customer asked for a delivery update.',
    ];

    public function test_ticket_writes_require_sign_in(): void
    {
        $ticket = $this->createTicket();

        $this->postJson(route('support-tickets.store'), [
            ...self::ISSUE,
            'customer_id' => $ticket->customer_id,
        ])->assertUnauthorized();

        $this->patchJson(route('support-tickets.status.update', $ticket), ['status' => 'in_progress'])
            ->assertUnauthorized();

        $this->assertDatabaseCount('support_tickets', 1);
        $this->assertSame(SupportTicketStatus::Open, $ticket->refresh()->status);
    }

    public function test_staff_can_create_an_open_ticket_and_cannot_supply_resolution_fields(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create())->postJson(route('support-tickets.store'), [
            ...self::ISSUE,
            'customer_id' => (string) $customer->id,
            'status' => 'resolved',
            'resolved_at' => '2020-01-01T10:00:00Z',
            'ticket_number' => 'user-supplied',
        ])->assertCreated()
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.subject', self::ISSUE['subject'])
            ->assertJsonPath('data.description', self::ISSUE['description'])
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', 'normal')
            ->assertJsonPath('data.resolved_at', null);

        $this->assertStringStartsWith('TKT-', SupportTicket::query()->sole()->ticket_number);
    }

    public function test_admin_can_create_a_ticket_with_explicit_priority(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->postJson(route('support-tickets.store'), [
                ...self::ISSUE,
                'customer_id' => Customer::factory()->create()->id,
                'priority' => 'high',
            ])->assertCreated()->assertJsonPath('data.priority', 'high');
    }

    public function test_ticket_creation_rejects_invalid_attributes(): void
    {
        $this->actingAs(User::factory()->create())->postJson(route('support-tickets.store'), [
            'customer_id' => 999,
            'subject' => str_repeat('a', 151),
            'description' => '',
            'priority' => 'urgent',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_id', 'subject', 'description', 'priority']);

        $this->assertDatabaseEmpty('support_tickets');
    }

    public function test_staff_and_admin_can_resolve_and_reopen_tickets_in_sequence(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-09 12:00:00', 'UTC'));
        $ticket = $this->createTicket();
        $url = route('support-tickets.status.update', $ticket);
        $staff = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($staff)->patchJson($url, ['status' => 'in_progress'])
            ->assertOk()->assertJsonPath('data.resolved_at', null);

        $this->actingAs($admin)->patchJson($url, ['status' => 'resolved', 'resolution' => 'First fix', 'resolved_at' => '2000-01-01T10:00:00Z'])
            ->assertOk()
            ->assertJsonPath('data.status', 'resolved')
            ->assertJsonPath('data.resolved_at', '2030-01-09T12:00:00+00:00');
        $this->assertDatabaseHas('support_tickets', ['id' => $ticket->id, 'resolved_at' => '2030-01-09 12:00:00']);

        $this->actingAs($staff)->patchJson($url, ['status' => 'open'])
            ->assertOk()->assertJsonPath('data.status', 'open')->assertJsonPath('data.resolved_at', null);
        $this->assertNull($ticket->refresh()->resolved_at);
        $this->patchJson($url, ['status' => 'in_progress'])->assertOk();
        $this->patchJson($url, ['status' => 'resolved', 'resolution' => 'Second fix'])->assertOk();
        $entries = $ticket->entries()->where('type', 'resolution')->get();
        $this->assertSame(['First fix', 'Second fix'], $entries->pluck('body')->all());
        $this->assertSame([$admin->id, $staff->id], $entries->pluck('user_id')->all());
    }

    public function test_resolution_is_required_before_resolving(): void
    {
        $ticket = $this->createTicket();
        $url = route('support-tickets.status.update', $ticket);
        $this->actingAs(User::factory()->create())->patchJson($url, ['status' => 'in_progress'])->assertOk();
        foreach ([null, '   ', str_repeat('a', 5001)] as $text) {
            $this->patchJson($url, ['status' => 'resolved', 'resolution' => $text])->assertJsonValidationErrors('resolution');
        }
        $this->assertSame(SupportTicketStatus::InProgress, $ticket->refresh()->status);
        $this->assertCount(0, $ticket->entries);
    }

    public function test_internal_comments_are_attributed_to_authenticated_employees(): void
    {
        $ticket = $this->createTicket();
        $url = route('support-tickets.comments.store', $ticket);
        $this->postJson($url, ['body' => 'Guest'])->assertUnauthorized();
        foreach ([UserRole::Staff, UserRole::Admin] as $role) {
            $actor = User::factory()->create(['role' => $role]);
            $this->actingAs($actor)->postJson($url, ['body' => '   '])->assertJsonValidationErrors('body');
            $this->post($url, ['body' => 'Checked', 'user_id' => 999, 'type' => 'resolution'])->assertRedirect(route('support-tickets.show', $ticket));
            $this->assertDatabaseHas('support_ticket_entries', ['support_ticket_id' => $ticket->id, 'type' => 'comment', 'user_id' => $actor->id, 'body' => 'Checked']);
        }
        $this->assertCount(2, $ticket->entries);
    }

    public function test_invalid_statuses_and_skipped_transitions_do_not_change_the_ticket(): void
    {
        $ticket = $this->createTicket();
        $url = route('support-tickets.status.update', $ticket);
        $this->actingAs(User::factory()->create());

        foreach (['closed', 'open', 'resolved'] as $status) {
            $this->patchJson($url, ['status' => $status, 'resolution' => 'Test'])
                ->assertUnprocessable()->assertJsonValidationErrors('status');
        }

        $this->assertSame(SupportTicketStatus::Open, $ticket->refresh()->status);
        $this->assertNull($ticket->resolved_at);
    }

    public function test_status_changes_cannot_overwrite_a_different_current_status(): void
    {
        $ticket = $this->createTicket();
        $actor = User::factory()->create();
        $service = app(SupportTicketService::class);
        $service->changeStatus($ticket->fresh(), SupportTicketStatus::InProgress, $actor);

        $this->expectException(ConflictHttpException::class);

        $service->changeStatus($ticket, SupportTicketStatus::InProgress, $actor);
    }

    private function createTicket(): SupportTicket
    {
        return Customer::factory()->create()->supportTickets()->create(self::ISSUE);
    }
}
