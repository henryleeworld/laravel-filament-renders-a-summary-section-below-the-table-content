<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Helpers\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label(__('Order ID'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->sortable()
                    ->searchable(),
                TextColumn::make('customer.name')
                    ->label(__('Customer'))
                    ->searchable()
                    ->sortable()
                    ->summarize([
                        Count::make()->label(__('Orders')),
                    ]),
                TextColumn::make('vendor.display_name')
                    ->label(__('Vendor'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label(__('Paid at'))
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('fulfilled_at')
                    ->label(__('Fulfilled at'))
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('subtotal_cents')
                    ->label(__('Subtotal'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('discount_cents')
                    ->label(__('Discount'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->label(__('Discounts given'))->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('platform_fee_cents')
                    ->label(__('Platform fee'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->label(__('Platform fees'))->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('tax_cents')
                    ->label(__('Tax'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->toggleable()
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('shipping_cents')
                    ->label(__('Shipping'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->toggleable()
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('total_cents')
                    ->label(__('Total'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->label(__('Gross revenue'))->money('USD', divideBy: 100),
                        Average::make()->label(__('Avg order value'))->money('USD', divideBy: 100),
                        Summarizer::make()
                            ->label(__('Net revenue'))
                            ->using(fn (QueryBuilder $query): string => Money::format(
                                $query->sum('total_cents')
                                - $query->sum('platform_fee_cents')
                                - $query->sum('discount_cents')
                                - $query->where('status', OrderStatus::Refunded)->sum('total_cents')
                            )),
                        Summarizer::make()
                            ->label(__('% fulfilled'))
                            ->using(function (QueryBuilder $query): string {
                                $paidCount = (clone $query)->whereNotNull('paid_at')->count();
                                $fulfilledCount = (clone $query)->whereNotNull('fulfilled_at')->count();

                                if ($paidCount === 0) {
                                    return __('N/A');
                                }

                                return round(($fulfilledCount / $paidCount) * 100, 2).'%';
                            }),
                    ]),
                TextColumn::make('coupon.code')
                    ->label(__('Coupon'))
                    ->badge()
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
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(OrderStatus::class)
                    ->multiple(),
                Filter::make('paid_at')
                    ->label(__('Paid at'))
                    ->form([
                        DatePicker::make('paid_from')
                            ->label(__('Paid from')),
                        DatePicker::make('paid_until')
                            ->label(__('Paid until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['paid_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('paid_at', '>=', $date),
                            )
                            ->when(
                                $data['paid_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('paid_at', '<=', $date),
                            );
                    }),
                SelectFilter::make('vendor_id')
                    ->label(__('Vendor'))
                    ->relationship('vendor', 'display_name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('coupon_id')
                    ->label(__('Coupon'))
                    ->relationship('coupon', 'code')
                    ->searchable()
                    ->preload(),
                Filter::make('refunded_only')
                    ->label(__('Refunded only'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('status', OrderStatus::Refunded)),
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
