<?php

namespace App\Services;

use App\Enums\SupportTicketStatus;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SupportTicketService
{
    /** @return LengthAwarePaginator<int, SupportTicket> */
    public function paginate(): LengthAwarePaginator
    {
        return SupportTicket::query()
            ->with('customer:id,name')
            ->latest('id')
            ->paginate(15, ['id', 'ticket_number', 'customer_id', 'subject', 'status', 'priority']);
    }

    /** @param array{customer_id: int|string, subject: string, description: string, priority?: string} $attributes */
    public function create(array $attributes): SupportTicket
    {
        return SupportTicket::query()->create($attributes);
    }

    public function changeStatus(SupportTicket $ticket, SupportTicketStatus $target, User $actor, ?string $resolution = null): SupportTicket
    {
        $current = $ticket->status;

        if ($target !== $current->next()) {
            throw ValidationException::withMessages([
                'status' => __('This ticket cannot move to the requested status.'),
            ]);
        }

        if ($target === SupportTicketStatus::Resolved && blank($resolution)) {
            throw ValidationException::withMessages(['resolution' => __('Describe how the issue was resolved.')]);
        }

        return DB::transaction(function () use ($ticket, $current, $target, $actor, $resolution) {
            $updated = SupportTicket::query()
                ->whereKey($ticket->getKey())
                ->where('status', $current->value)
                ->update([
                    'status' => $target->value,
                    'resolved_at' => $target === SupportTicketStatus::Resolved ? now('UTC') : null,
                ]);

            if ($updated === 0) {
                throw new ConflictHttpException(__('The ticket status changed. Reload the ticket and try again.'));
            }

            if ($target === SupportTicketStatus::Resolved) {
                $ticket->entries()->create(['type' => 'resolution', 'body' => $resolution, 'user_id' => $actor->id]);
            }

            return $ticket->refresh();
        });
    }
}
