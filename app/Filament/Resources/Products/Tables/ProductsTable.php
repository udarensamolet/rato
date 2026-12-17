<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\TintPalette;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('Снимка')
                    ->disk('public')
                    ->square(),

                TextColumn::make('name')
                    ->label('Наименование')
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                IconColumn::make('is_interior')
                    ->label('Интериор')
                    ->boolean(),

                IconColumn::make('is_exterior')
                    ->label('Екстериор')
                    ->boolean(),

                TextColumn::make('tint_palettes')
                    ->label('Тонира се в')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => TintPalette::tryFrom($state)?->shortLabel() ?? $state)
                    ->placeholder('Не се тонира')
                    ->toggleable(),

                TextColumn::make('starting_price')
                    ->label('От цена')
                    ->money('EUR')
                    ->sortable(),

                TextColumn::make('estimated_time')
                    ->label('Срок')
                    ->toggleable(),

                TextColumn::make('sort_order')
                    ->label('Подредба')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Обновен')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Активни')
                    ->trueLabel('Само активни')
                    ->falseLabel('Само неактивни')
                    ->placeholder('Всички'),

                TernaryFilter::make('is_interior')
                    ->label('За интериор')
                    ->placeholder('Всички'),

                TernaryFilter::make('is_exterior')
                    ->label('За екстериор')
                    ->placeholder('Всички'),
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
