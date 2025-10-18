<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('vendor_id')
                    ->label(__('Vendor'))
                    ->relationship('vendor', 'id')
                    ->required(),
                Select::make('category_id')
                    ->label(__('Category'))
                    ->relationship('category', 'name')
                    ->required(),
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required(),
                TextInput::make('sku')
                    ->label(__('SKU'))
                    ->required(),
                TextInput::make('price_cents')
                    ->label(__('Price in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('cost_cents')
                    ->label(__('Cost in cents'))
                    ->numeric()
                    ->required(),
                TextInput::make('stock')
                    ->label(__('Stock'))
                    ->numeric()
                    ->default(0)
                    ->required(),
                Toggle::make('is_active')
                    ->label(__('Is active'))
                    ->required(),
                TextInput::make('rating')
                    ->label(__('Rating'))
                    ->numeric(),
            ]);
    }
}
