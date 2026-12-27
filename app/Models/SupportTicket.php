<?php

namespace App\Models;

use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class SupportTicket extends Model
{
    protected $attributes = [
        'status' => SupportTicketStatus::Open->value,
        'priority' => SupportTicketPriority::Normal->value,
    ];

    protected $fillable = [
        'customer_id',
        'subject',
        'description',
        'priority',
    ];

    protected static function booted(): void
    {
        static::creating(function (SupportTicket $ticket): void {
            $ticket->ticket_number = 'TKT-'.Str::upper((string) Str::ulid());
        });
    }

    protected function casts(): array
    {
        return [
            'status' => SupportTicketStatus::class,
            'priority' => SupportTicketPriority::class,
            'resolved_at' => 'immutable_datetime',
        ];
    }

    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereIn('status', [SupportTicketStatus::Open->value, SupportTicketStatus::InProgress->value]);
    }

    public function scopeResolved(Builder $query): Builder
    {
        return $query->where('status', SupportTicketStatus::Resolved->value);
    }

    public function scopeHighPriority(Builder $query): Builder
    {
        return $query->where('priority', SupportTicketPriority::High->value);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(SupportTicketEntry::class)->orderBy('id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
