<?php

namespace App\Filament\Resources\Peristiwas\Pages;

use App\Filament\Resources\Peristiwas\PeristiwaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPeristiwas extends ListRecords
{
    protected static string $resource = PeristiwaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
