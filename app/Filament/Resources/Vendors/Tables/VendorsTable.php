<?php

namespace App\Filament\Resources\Vendors\Tables;

use App\Enums\PayoutStatus;
use App\Enums\VendorStatus;
use App\Helpers\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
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

class VendorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $query
                    ->withSum([
                        'orders as sales_last_30_days' => fn (Builder $query) => $query
                            ->where('created_at', '>=', now()->subDays(30)),
                    ], 'total_cents')
                    ->with([
                        'payouts' => fn ($query) => $query->latest()->limit(1)
                    ]);
            })
            ->columns([
                TextColumn::make('id')
                    ->label(__('Vendor ID'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('display_name')
                    ->label(__('Display name'))
                    ->searchable()
                    ->sortable()
                    ->summarize([
                        Count::make()->label(__('Vendors')),
                    ]),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->sortable()
                    ->summarize([
                        Summarizer::make()
                            ->label(__('% active vendors'))
                            ->using(function (QueryBuilder $query): string {
                                $totalVendors = (clone $query)->count();
                                $activeVendors = (clone $query)->where('status', VendorStatus::Active)->count();

                                if ($totalVendors === 0) {
                                    return __('N/A');
                                }

                                return round(($activeVendors / $totalVendors) * 100, 2).'%';
                            }),
                    ]),
                TextColumn::make('onboarding_completed_at')
                    ->label(__('Onboarding completed at'))
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? __('Ready') : __('Incomplete'))
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->sortable(),
                TextColumn::make('sales_last_30_days')
                    ->label(__('Sales last 30 days'))
                    ->formatStateUsing(fn ($state) => Money::format($state ?? 0))
                    ->summarize([
                        Sum::make()
                            ->label(__('Sales last 30 days (total)'))
                            ->formatStateUsing(fn ($state) => Money::format($state ?? 0)),
                    ]),
                TextColumn::make('last_payout_status')
                    ->label(__('Last payout status'))
                    ->badge()
                    ->state(fn ($record) => $record->payouts->first()?->status ?? __('N/A')),
                TextColumn::make('user.name')
                    ->label(__('Owner'))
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
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(VendorStatus::class),
                TernaryFilter::make('onboarding_completed')
                    ->label(__('Onboarding completed'))
                    ->placeholder(__('All vendors'))
                    ->trueLabel(__('Completed'))
                    ->falseLabel(__('Incomplete'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('onboarding_completed_at'),
                        false: fn (Builder $query) => $query->whereNull('onboarding_completed_at'),
                    ),
                Filter::make('has_sales_past_30_days')
                    ->label(__('Has sales past 30 days'))
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        return $query->whereHas('orders', function (Builder $query) {
                            $query->where('created_at', '>=', now()->subDays(30));
                        });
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
