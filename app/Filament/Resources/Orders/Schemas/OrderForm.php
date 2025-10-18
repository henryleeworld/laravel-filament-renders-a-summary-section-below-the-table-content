<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->label(__('Customer'))
                    ->relationship('customer', 'name')
                    ->required(),
                Select::make('vendor_id')
                    ->label(__('Vendor'))
                    ->relationship('vendor', 'id')
                    ->required(),
                Select::make('status')
                    ->label(__('Status'))
                    ->options(OrderStatus::class)
                    ->default('pending')
                    ->required(),
                TextInput::make('subtotal_cents')
                    ->label(__('Subtotal in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('discount_cents')
                    ->label(__('Discount in cents'))
                    ->numeric()
                    ->default(0)
                    ->required(),
                TextInput::make('platform_fee_cents')
                    ->label(__('Platform fee in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('tax_cents')
                    ->label(__('Tax in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('shipping_cents')
                    ->label(__('Shipping in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('total_cents')
                    ->label(__('Total in cents'))
                    ->numeric()
                    ->required(),
                Select::make('coupon_id')
                    ->label(__('Coupon'))
                    ->relationship('coupon', 'id'),
                DateTimePicker::make('paid_at')
                    ->label(__('Paid at')),
                DateTimePicker::make('fulfilled_at')
                    ->label(__('Fulfilled at')),
                DateTimePicker::make('refunded_at')
                    ->label(__('Refunded at')),
            ]);
    }
}
