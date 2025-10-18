<?php

namespace App\Filament\Resources\Payouts\Tables;

use App\Enums\PayoutStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PayoutsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vendor.display_name')
                    ->label(__('Vendor'))
                    ->searchable()
                    ->sortable()
                    ->summarize([
                        Count::make()->label(__('Payout records')),
                    ]),
                TextColumn::make('period')
                    ->label(__('Period'))
                    ->state(fn ($record) => $record->period_start_date->format('M d').' → '.$record->period_end_date->format('M d, Y'))
                    ->sortable(['period_start_date']),
                TextColumn::make('gross_sales_cents')
                    ->label(__('Gross sales'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->label(__('Gross Sales (Period)'))->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('platform_fees_cents')
                    ->label(__('Platform fees'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('refunds_cents')
                    ->label(__('Refunds'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('net_payout_cents')
                    ->label(__('Net payout'))
                    ->money('USD', divideBy: 100)
                    ->sortable()
                    ->summarize([
                        Sum::make()->label(__('Total payouts'))->money('USD', divideBy: 100),
                        Average::make()->label(__('Avg payout'))->money('USD', divideBy: 100),
                    ]),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->sortable(),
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
            ->defaultSort('period_start_date', 'desc')
            ->filters([
                Filter::make('period')
                    ->label(__('Period'))
                    ->form([
                        DatePicker::make('period_from')
                            ->label(__('Period from')),
                        DatePicker::make('period_until')
                            ->label(__('Period until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['period_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('period_start_date', '>=', $date),
                            )
                            ->when(
                                $data['period_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('period_end_date', '<=', $date),
                            );
                    }),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(PayoutStatus::class),
                SelectFilter::make('vendor_id')
                    ->label(__('Vendor'))
                    ->relationship('vendor', 'display_name')
                    ->searchable()
                    ->preload(),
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
