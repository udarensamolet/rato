<?php

namespace App\Filament\Resources\SocialLinks\Tables;

use App\Enums\SourcePlatform;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SocialLinksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('platform')
                    ->label('Платформа')
                    ->badge(),

                TextColumn::make('label')
                    ->label('Надпис')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('url')
                    ->label('Адрес')
                    ->searchable()
                    ->limit(48)
                    ->tooltip(fn ($state) => $state)
                    ->copyable(),

                TextColumn::make('prefilled_message')
                    ->label('Собствено съобщение')
                    ->formatStateUsing(fn (?string $state) => filled($state) ? 'Да' : 'Общото')
                    ->badge()
                    ->color(fn (?string $state) => filled($state) ? 'success' : 'gray'),

                TextColumn::make('sort_order')
                    ->label('Подредба')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Активни')
                    ->trueLabel('Само активни')
                    ->falseLabel('Само неактивни')
                    ->placeholder('Всички'),

                SelectFilter::make('platform')
                    ->label('Платформа')
                    ->options(SourcePlatform::class),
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
