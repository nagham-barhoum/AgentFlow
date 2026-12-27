<?php

namespace App\Http\Controllers;

use App\Enums\SupportTicketStatus;
use App\Http\Requests\SupportTickets\StoreSupportTicketRequest;
use App\Http\Requests\SupportTickets\UpdateSupportTicketStatusRequest;
use App\Http\Resources\SupportTicketResource;
use App\Models\Customer;
use App\Models\SupportTicket;
use App\Services\SupportTicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SupportTicketController extends Controller
{
    public function __construct(private SupportTicketService $supportTicketService) {}

    public function index(): Response
    {
        $tickets = $this->supportTicketService->paginate()->through(fn (SupportTicket $ticket): array => [
            'id' => $ticket->id,
            'ticket_number' => $ticket->ticket_number,
            'subject' => $ticket->subject,
            'status' => $ticket->status->value,
            'priority' => $ticket->priority->value,
            'customer' => $ticket->customer->only(['id', 'name']),
        ]);

        return Inertia::render('support-tickets/index', ['tickets' => $tickets]);
    }

    public function create(): Response
    {
        return Inertia::render('support-tickets/create', [
            'customers' => Customer::query()->orderBy('name')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, SupportTicket $supportTicket): Response
    {
        return Inertia::render('support-tickets/show', [
            'ticket' => (new SupportTicketResource($supportTicket->load('customer:id,name')))->resolve($request),
            'entries' => $supportTicket->entries()->with('author:id,name')->get()->map(fn ($entry) => [
                'id' => $entry->id,
                'type' => $entry->type,
                'body' => $entry->body,
                'author' => $entry->author?->name,
                'created_at' => $entry->created_at->utc()->toIso8601String(),
            ]),
            'nextStatus' => $supportTicket->status->next()->value,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(StoreSupportTicketRequest $request): SupportTicketResource|RedirectResponse
    {
        $ticket = $this->supportTicketService->create($request->validated());

        if ($request->expectsJson()) {
            return new SupportTicketResource($ticket->load('customer:id,name'));
        }

        return to_route('support-tickets.show', $ticket)->with('status', __('Ticket created.'));
    }

    public function comment(Request $request, SupportTicket $supportTicket): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $supportTicket->entries()->create([
            'type' => 'comment',
            'body' => $data['body'],
            'user_id' => $request->user()->id,
        ]);

        return to_route('support-tickets.show', $supportTicket)->with('status', __('Internal comment added.'));
    }

    public function updateStatus(UpdateSupportTicketStatusRequest $request, SupportTicket $supportTicket): SupportTicketResource|RedirectResponse
    {
        $target = SupportTicketStatus::from($request->validated('status'));

        try {
            $ticket = $this->supportTicketService->changeStatus($supportTicket, $target, $request->user(), $request->validated('resolution'));
        } catch (ConflictHttpException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return to_route('support-tickets.show', $supportTicket)->withErrors(['status' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return new SupportTicketResource($ticket->load('customer:id,name'));
        }

        return to_route('support-tickets.show', $ticket)->with('status', match ($target) {
            SupportTicketStatus::Open => __('Ticket reopened.'),
            SupportTicketStatus::InProgress => __('Ticket marked in progress.'),
            SupportTicketStatus::Resolved => __('Ticket resolved.'),
        });
    }
}
