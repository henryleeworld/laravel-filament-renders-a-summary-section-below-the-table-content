<?php

namespace App\Filament\Resources\Payouts\Schemas;

use App\Enums\PayoutStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PayoutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('vendor_id')
                    ->label(__('Vendor'))
                    ->relationship('vendor', 'id')
                    ->required(),
                DatePicker::make('period_start_date')
                    ->label(__('Period start date'))
                    ->required(),
                DatePicker::make('period_end_date')
                    ->label(__('Period end date'))
                    ->required(),
                TextInput::make('gross_sales_cents')
                    ->label(__('Gross sales in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('platform_fees_cents')
                    ->label(__('Platform fees in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('refunds_cents')
                    ->label(__('Refunds in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('net_payout_cents')
                    ->label(__('Net payout in cents'))
                    ->numeric()
                    ->required(),
                Select::make('status')
                    ->label(__('Status'))
                    ->options(PayoutStatus::class)
                    ->default('pending')
                    ->required(),
            ]);
    }
}
