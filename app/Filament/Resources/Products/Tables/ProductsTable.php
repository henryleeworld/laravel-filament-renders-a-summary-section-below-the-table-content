<?php

namespace App\Filament\Resources\Products\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendor.display_name')
                    ->label(__('Vendor'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label(__('Category'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price_cents')
                    ->label(__('Price'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Average::make()->money('USD', divideBy: 100),
                        Sum::make()->money('USD', divideBy: 100)->label(__('Total value')),
                    ]),
                TextColumn::make('cost_cents')
                    ->label(__('Cost'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('margin')
                    ->label(__('Gross margin %'))
                    ->state(function ($record) {
                        if ($record->price_cents === 0) {
                            return __('N/A');
                        }

                        return round((($record->price_cents - $record->cost_cents) / $record->price_cents) * 100, 2).'%';
                    })
                    ->summarize([
                        Summarizer::make()
                            ->label(__('Avg Margin %'))
                            ->using(function (QueryBuilder $query): string {
                                $products = $query->where('price_cents', '>', 0)->get();

                                if ($products->count() === 0) {
                                    return __('N/A');
                                }

                                $avgMargin = $products->avg(function ($product) {
                                    return (($product->price_cents - $product->cost_cents) / $product->price_cents) * 100;
                                });

                                return round($avgMargin, 2).'%';
                            }),
                    ]),
                TextColumn::make('stock')
                    ->label(__('Stock'))
                    ->numeric()
                    ->sortable()
                    ->summarize([
                        Sum::make()->label(__('Units in stock')),
                    ]),
                IconColumn::make('is_active')
                    ->label(__('Is active'))
                    ->boolean()
                    ->summarize([
                        Summarizer::make()
                            ->label(__('% active in stock'))
                            ->using(function (QueryBuilder $query): string {
                                $activeProducts = (clone $query)->where('is_active', true)->count();
                                $activeInStock = (clone $query)->where('is_active', true)->where('stock', '>', 0)->count();

                                if ($activeProducts === 0) {
                                    return __('N/A');
                                }

                                return round(($activeInStock / $activeProducts) * 100, 2).'%';
                            }),
                    ]),
                TextColumn::make('rating')
                    ->label(__('Rating'))
                    ->numeric(decimalPlaces: 2)
                    ->sortable()
                    ->default('—'),
                TextColumn::make('sku')
                    ->label(__('SKU'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('Created at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('Updated at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('category_id')
                    ->label(__('Category'))
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('vendor_id')
                    ->label(__('Vendor'))
                    ->relationship('vendor', 'display_name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label(__('Active only'))
                    ->placeholder(__('All products'))
                    ->trueLabel(__('Active only'))
                    ->falseLabel(__('Inactive only')),
                Filter::make('low_stock')
                    ->label(__('Low stock (< 10)'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('stock', '<', 10)),
                Filter::make('unrated')
                    ->label(__('Unrated'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNull('rating')),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
