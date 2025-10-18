<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PayoutStatus: string implements HasLabel
{
    case Failed = 'failed';
    case InTransit = 'in_transit';
    case Paid = 'paid';
    case Pending = 'pending';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Failed => __('Failed'),
            self::InTransit => __('In transit'),
            self::Paid => __('Paid'),
            self::Pending => __('Pending'),
        };
    }
}
