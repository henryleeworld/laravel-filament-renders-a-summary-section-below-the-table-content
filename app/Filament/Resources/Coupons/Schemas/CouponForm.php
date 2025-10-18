<?php

namespace App\Filament\Resources\Coupons\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CouponForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('Code'))
                    ->required(),
                Textarea::make('description')
                    ->label(__('Description'))
                    ->columnSpanFull(),
                TextInput::make('discount_percent')
                    ->label(__('Discount percent'))
                    ->numeric()
                    ->required(),
                Toggle::make('is_active')
                    ->label(__('Is active'))
                    ->required(),
                TextInput::make('max_redemptions')
                    ->label(__('Max redemptions'))
                    ->numeric(),
                DateTimePicker::make('expires_at')
                    ->label(__('Expires at')),
            ]);
    }
}
