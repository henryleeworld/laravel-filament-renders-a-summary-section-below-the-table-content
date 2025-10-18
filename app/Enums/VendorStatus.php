<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum VendorStatus: string implements HasLabel
{
    case Active = 'active';
    case Banned = 'banned';
    case Paused = 'paused';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::Banned => __('Banned'),
            self::Paused => __('Paused'),
        };
    }
}
