<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderStatus;
use App\Enums\SourcePlatform;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Newest first: the admin works from the most recent enquiry down.
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order_number')
                    ->label('Номер')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold'),

                TextColumn::make('customer_name')
                    ->label('Клиент')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('customer_contact')
                    ->label('Контакт')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('source_platform')
                    ->label('Платформа')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge(),

                TextColumn::make('product.name')
                    ->label('Продукт')
                    ->searchable()
                    ->limit(28)
                    ->toggleable(),

                TextColumn::make('color.name')
                    ->label('Цвят')
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('quantity')
                    ->label('Кол.')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('price')
                    ->label('Цена')
                    ->money('BGN')
                    ->sortable(),

                TextColumn::make('deadline')
                    ->label('Срок')
                    ->date('d.m.Y')
                    ->sortable()
                    // Flag anything overdue that is not finished yet.
                    ->color(fn ($state, $record) => $state
                        && $state->isPast()
                        && ! in_array($record->status, [OrderStatus::Completed, OrderStatus::Cancelled], true)
                            ? 'danger'
                            : null),

                TextColumn::make('created_at')
                    ->label('Създадена')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(OrderStatus::class)
                    ->multiple(),

                SelectFilter::make('source_platform')
                    ->label('Платформа')
                    ->options(SourcePlatform::class)
                    ->multiple(),

                Filter::make('deadline')
                    ->label('Краен срок')
                    ->schema([
                        DatePicker::make('deadline_from')->label('Срок от')->native(false),
                        DatePicker::make('deadline_until')->label('Срок до')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['deadline_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('deadline', '>=', $date))
                        ->when($data['deadline_until'] ?? null, fn (Builder $q, $date) => $q->whereDate('deadline', '<=', $date))),

                Filter::make('created_at')
                    ->label('Дата на създаване')
                    ->schema([
                        DatePicker::make('created_from')->label('Създадена от')->native(false),
                        DatePicker::make('created_until')->label('Създадена до')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['created_from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                        ->when($data['created_until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date))),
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
