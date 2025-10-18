<?php

namespace App\Filament\Resources\Coupons\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class CouponsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('Code'))
                    ->searchable()
                    ->badge()
                    ->sortable()
                    ->summarize([
                        Count::make()->label(__('Coupons')),
                    ]),
                TextColumn::make('discount_percent')
                    ->label(__('Discount percent'))
                    ->numeric()
                    ->sortable()
                    ->suffix('%')
                    ->summarize([
                        Average::make()->numeric(decimalPlaces: 2)->suffix('%'),
                        Summarizer::make()
                            ->label(__('Max discount'))
                            ->using(fn (QueryBuilder $query): string => $query->max('discount_percent').'%'),
                    ]),
                IconColumn::make('is_active')
                    ->label(__('Is active'))
                    ->boolean(),
                TextColumn::make('max_redemptions')
                    ->label(__('Max redemptions'))
                    ->numeric()
                    ->sortable()
                    ->default(__('Unlimited')),
                TextColumn::make('redemptions_count')
                    ->label(__('Redemptions'))
                    ->state(fn ($record) => $record->orders()->count())
                    ->summarize([
                        Summarizer::make()
                            ->label(__('Total redemptions'))
                            ->using(function (QueryBuilder $query): int {
                                $couponIds = (clone $query)->pluck('id');

                                return \App\Models\Order::whereIn('coupon_id', $couponIds)->count();
                            }),
                        Summarizer::make()
                            ->label(__('Redemption rate %'))
                            ->using(function (QueryBuilder $query): string {
                                $totalOrders = \App\Models\Order::count();
                                if ($totalOrders === 0) {
                                    return __('N/A');
                                }

                                $couponIds = (clone $query)->pluck('id');
                                $ordersWithCoupon = \App\Models\Order::whereIn('coupon_id', $couponIds)->count();

                                $rate = ($ordersWithCoupon / $totalOrders) * 100;

                                return round($rate, 2).'%';
                            }),
                    ]),
                TextColumn::make('expires_at')
                    ->label(__('Expires at'))
                    ->date()
                    ->sortable()
                    ->color(fn ($state) => $state && $state->isPast() ? 'danger' : null),
                TextColumn::make('description')
                    ->label(__('Description'))
                    ->limit(30)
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
                TernaryFilter::make('is_active')
                    ->label(__('Is active'))
                    ->placeholder(__('All coupons'))
                    ->trueLabel(__('Active only'))
                    ->falseLabel(__('Inactive only')),
                Filter::make('expired')
                    ->label(__('Expired'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->where('expires_at', '<', now())),
                Filter::make('near_expiry')
                    ->label(__('Near expiry (<= 7 days)'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '>=', now())
                        ->where('expires_at', '<=', now()->addDays(7))),
                Filter::make('low_remaining')
                    ->label(__('Low remaining redemptions'))
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        return $query->whereNotNull('max_redemptions')
                            ->whereRaw('(SELECT COUNT(*) FROM orders WHERE orders.coupon_id = coupons.id) >= max_redemptions * 0.8');
                    }),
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
