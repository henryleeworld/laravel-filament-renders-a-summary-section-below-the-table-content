<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasLabel
{
    case Cancelled = 'cancelled';
    case Fulfilled = 'fulfilled';
    case Paid = 'paid';
    case Pending = 'pending';
    case Refunded = 'refunded';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Cancelled => __('Cancelled'),
            self::Fulfilled => __('Fulfilled'),
            self::Paid => __('Paid'),
            self::Pending => __('Pending'),
            self::Refunded => __('Refunded'),
        };
    }
}
