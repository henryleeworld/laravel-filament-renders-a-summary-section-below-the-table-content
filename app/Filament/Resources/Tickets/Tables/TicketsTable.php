<?php

namespace App\Filament\Resources\Tickets\Tables;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class TicketsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label(__('Ticket ID'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('priority')
                    ->label(__('Priority'))
                    ->badge()
                    ->sortable()
                    ->color(fn ($state) => match ($state) {
                        TicketPriority::Urgent => 'danger',
                        TicketPriority::High => 'warning',
                        TicketPriority::Normal => 'info',
                        TicketPriority::Low => 'gray',
                    })
                    ->summarize([
                        Count::make()->label(__('Tickets')),
                        Count::make()
                            ->label(__('Urgent'))
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::Urgent)),
                        Count::make()
                            ->label(__('High'))
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::High)),
                        Count::make()
                            ->label(__('Normal'))
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::Normal)),
                        Count::make()
                            ->label(__('Low'))
                            ->query(fn (QueryBuilder $query) => $query->where('priority', TicketPriority::Low)),
                    ]),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('opened_at')
                    ->label(__('Opened at'))
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('first_response_at')
                    ->label(__('First response at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('resolved_at')
                    ->label(__('Resolved at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('first_response_mins')
                    ->label(__('First response (minutes)'))
                    ->state(fn ($record) => $record->first_response_mins ?? '—')
                    ->summarize([
                        Summarizer::make()
                            ->label(__('Avg first response (minutes)'))
                            ->using(function (QueryBuilder $query) {
                                $result = (clone $query)
                                    ->whereNotNull('first_response_at')
                                    ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, opened_at, first_response_at)) as avg_mins')
                                    ->first();
                                if (! $result || $result->avg_mins === null) {
                                    return __('N/A');
                                }
                                return round($result->avg_mins, 2).' mins';
                            }),
                        Summarizer::make()
                            ->label(__('First response SLA %'))
                            ->using(function (QueryBuilder $query): string {
                                $total = (clone $query)->whereNotNull('first_response_at')->count();
                                if ($total === 0) {
                                    return __('N/A');
                                }
                                $withinSla = (clone $query)
                                    ->whereNotNull('first_response_at')
                                    ->whereRaw('TIMESTAMPDIFF(MINUTE, opened_at, first_response_at) <= 60')
                                    ->count();
                                $percentage = ($withinSla / $total) * 100;
                                return round($percentage, 2).'%';
                            }),
                    ]),
                TextColumn::make('resolution_hours')
                    ->label(__('Resolution (hours)'))
                    ->state(fn ($record) => $record->resolution_hours ?? '—')
                    ->summarize([
                        Summarizer::make()
                            ->label(__('Avg resolution (hours)'))
                            ->using(function (QueryBuilder $query) {
                                $result = (clone $query)
                                    ->whereNotNull('resolved_at')
                                    ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, opened_at, resolved_at)) as avg_hours')
                                    ->first();
                                if (! $result || $result->avg_hours === null) {
                                    return __('N/A');
                                }
                                return round($result->avg_hours, 2).' hrs';
                            }),
                        Summarizer::make()
                            ->label(__('Resolution SLA %'))
                            ->using(function (QueryBuilder $query): string {
                                $total = (clone $query)->whereNotNull('resolved_at')->count();
                                if ($total === 0) {
                                    return __('N/A');
                                }
                                $withinSla = (clone $query)
                                    ->whereNotNull('resolved_at')
                                    ->whereRaw('TIMESTAMPDIFF(HOUR, opened_at, resolved_at) <= 72')
                                    ->count();
                                $percentage = ($withinSla / $total) * 100;
                                return round($percentage, 2).'%';
                            }),
                    ]),
                TextColumn::make('vendor.display_name')
                    ->label(__('Vendor'))
                    ->toggleable(),
                TextColumn::make('order_id')
                    ->label(__('Order ID'))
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
            ->defaultSort('opened_at', 'desc')
            ->filters([
                SelectFilter::make('priority')
                    ->label(__('Priority'))
                    ->options(TicketPriority::class),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(TicketStatus::class),
                Filter::make('breached_sla')
                    ->label(__('Breached SLA'))
                    ->toggle()
                    ->query(function (Builder $query): Builder {
                        return $query->where(function (Builder $query) {
                            $query->whereNotNull('first_response_at')
                                ->whereRaw('TIMESTAMPDIFF(MINUTE, opened_at, first_response_at) > 60');
                        })->orWhere(function (Builder $query) {
                            $query->whereNotNull('resolved_at')
                                ->whereRaw('TIMESTAMPDIFF(HOUR, opened_at, resolved_at) > 72');
                        });
                    }),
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
