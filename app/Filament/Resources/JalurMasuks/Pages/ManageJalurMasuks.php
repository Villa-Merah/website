<?php

namespace App\Filament\Resources\JalurMasuks\Pages;

use App\Filament\Resources\JalurMasuks\JalurMasukResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageJalurMasuks extends ManageRecords
{
    protected static string $resource = JalurMasukResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
