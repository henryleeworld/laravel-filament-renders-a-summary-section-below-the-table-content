<?php

namespace App\Filament\Resources\Tickets\Schemas;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class TicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->label(__('Order'))
                    ->relationship('order', 'id'),
                Select::make('vendor_id')
                    ->label(__('Vendor'))
                    ->relationship('vendor', 'id'),
                Select::make('priority')
                    ->label(__('Priority'))
                    ->options(TicketPriority::class)
                    ->default('normal')
                    ->required(),
                Select::make('status')
                    ->label(__('Status'))
                    ->options(TicketStatus::class)
                    ->default('open')
                    ->required(),
                DateTimePicker::make('opened_at')
                    ->label(__('Opened at'))
                    ->required(),
                DateTimePicker::make('first_response_at')
                    ->label(__('First response at')),
                DateTimePicker::make('resolved_at')
                    ->label(__('Resolved at')),
            ]);
    }
}
