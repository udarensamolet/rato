<?php

namespace App\Filament\Resources\Colors\Pages;

use App\Enums\ColorCollection;
use App\Filament\Resources\Colors\ColorResource;
use Filament\Resources\Pages\CreateRecord;

class CreateColor extends CreateRecord
{
    protected static string $resource = ColorResource::class;

    /**
     * Hand-created colours always belong to PATO. Without this a new row could
     * land in the imported namespace and collide with a future import.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['collection'] = ColorCollection::Pato->value;
        $data['code'] = null;

        return $data;
    }
}
