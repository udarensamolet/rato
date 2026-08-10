<?php

namespace App\Filament\Resources\Colors\Tables;

use App\Enums\AvailabilityStatus;
use App\Enums\ColorBrightness;
use App\Enums\ColorCollection;
use App\Enums\ColorFamily;
use App\Enums\ColorWarmth;
use App\Models\Color;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ColorsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Loads the order count once for the page instead of once per row:
            // Filament resolves record-action visibility inside the row loop, so
            // an ->exists() check there is an N+1 on every render and keystroke.
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('orders'))
            ->defaultSort('sort_order')
            // Both lines are required. Reorder mode otherwise bypasses pagination
            // entirely (HasRecords falls back to $query->get()) and hydrates all
            // 1,300+ imported rows into one Livewire request.
            ->paginatedWhileReordering()
            ->reorderable(
                'sort_order',
                condition: fn (HasTable $livewire): bool => ($livewire->getTableFilterState('collection')['value'] ?? null)
                    === ColorCollection::Pato->value,
            )
            ->deferFilters()
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistSortInSession()
            ->filtersFormColumns(3)
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50, 100])
            ->columns([
                ColorColumn::make('hex_code')
                    ->label('Мостра'),

                TextColumn::make('code')
                    ->label('Код')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('name')
                    ->label('Име')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('collection')
                    ->label('Колекция')
                    ->badge(),

                // Plain text, never ->badge(): ten families do not fit
                // Filament's six built-in badge colours.
                TextColumn::make('family')
                    ->label('Семейство')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('warmth')
                    ->label('Топлина')
                    ->badge()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('availability_status')
                    ->label('Наличност')
                    ->badge()
                    ->toggleable(),

                TextColumn::make('sort_order')
                    ->label('Подредба')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),

                TextColumn::make('orders_count')
                    ->label('Поръчки')
                    ->numeric()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->label('Обновен')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Defaults to PATO so the owner lands on their own dozen shades
                // and today's workflow (including reordering) is unchanged.
                SelectFilter::make('collection')
                    ->label('Колекция')
                    ->options(ColorCollection::class)
                    ->default(ColorCollection::Pato->value),

                TernaryFilter::make('is_active')
                    ->label('Активни')
                    ->trueLabel('Само активни')
                    ->falseLabel('Само неактивни')
                    ->placeholder('Всички'),

                SelectFilter::make('availability_status')
                    ->label('Наличност')
                    ->options(AvailabilityStatus::class),

                SelectFilter::make('family')
                    ->label('Семейство')
                    ->options(ColorFamily::options()),

                SelectFilter::make('warmth')
                    ->label('Топлина')
                    ->options(ColorWarmth::options()),

                SelectFilter::make('brightness')
                    ->label('Яркост')
                    ->options(ColorBrightness::options()),

                TernaryFilter::make('is_dusty')
                    ->label('Прашно')
                    ->placeholder('Всички'),

                TernaryFilter::make('is_exterior')
                    ->label('Специално за външна употреба')
                    ->placeholder('Всички'),
            ])
            ->recordActions([
                EditAction::make(),
                // Reads the count loaded above; the policy enforces the same rule.
                DeleteAction::make()
                    ->visible(fn (Color $record): bool => ! $record->isImported() && ($record->orders_count ?? 0) === 0),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('activate')
                        ->label('Активирай')
                        ->icon('heroicon-m-eye')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('Избраните цветове ще станат видими на сайта.')
                        ->chunkSelectedRecords(200)
                        ->action(fn (Collection $records) => Color::whereKey($records->pluck('id'))->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Цветовете са активирани.')->success()->send()),

                    BulkAction::make('deactivate')
                        ->label('Скрий')
                        ->icon('heroicon-m-eye-slash')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('Избраните цветове ще бъдат скрити от сайта.')
                        ->chunkSelectedRecords(200)
                        ->action(fn (Collection $records) => Color::whereKey($records->pluck('id'))->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Цветовете са скрити.')->success()->send()),

                    BulkAction::make('setAvailability')
                        ->label('Промени наличността')
                        ->icon('heroicon-m-clock')
                        ->schema([
                            Select::make('availability_status')
                                ->label('Наличност')
                                ->options(AvailabilityStatus::class)
                                ->required()
                                ->native(false),
                        ])
                        ->chunkSelectedRecords(200)
                        ->action(fn (Collection $records, array $data) => Color::whereKey($records->pluck('id'))
                            ->update(['availability_status' => $data['availability_status']]))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Наличността е обновена.')->success()->send()),

                    DeleteBulkAction::make()
                        ->modalDescription('Изтриват се само собствени цветове без свързани поръчки. Внесените от Vitex се скриват, не се трият.'),
                ]),
            ]);
    }
}
