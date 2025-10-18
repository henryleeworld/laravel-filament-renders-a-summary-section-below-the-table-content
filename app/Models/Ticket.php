<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    /** @use HasFactory<\Database\Factories\TicketFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'vendor_id',
        'priority',
        'status',
        'opened_at',
        'first_response_at',
        'resolved_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'opened_at' => 'datetime',
            'first_response_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * Get the order that owns the ticket.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the vendor that owns the ticket.
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Get the ticket's first response minutes.
     */
    protected function firstResponseMins(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->first_response_at && $this->opened_at
                ? $this->opened_at->diffInMinutes($this->first_response_at)
                : null,
        );
    }

    /**
     * Get the ticket's resolution hours.
     */
    protected function resolutionHours(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->resolved_at && $this->opened_at
                ? $this->opened_at->diffInHours($this->resolved_at)
                : null,
        );
    }
}
