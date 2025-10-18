<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TicketStatus: string implements HasLabel
{
    case AwaitingCustomer = 'awaiting_customer';
    case Closed = 'closed';
    case Open = 'open';
    case Resolved = 'resolved';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::AwaitingCustomer => __('Awaiting customer'),
            self::Closed => __('Closed'),
            self::Open => __('Open'),
            self::Resolved => __('Resolved'),
        };
    }
}
