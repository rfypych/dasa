<?php

namespace App\Filament\Resources\Wilayahs\Pages;

use App\Filament\Resources\Wilayahs\WilayahResource;
use App\Support\BaganWilayah;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class ListWilayahs extends ListRecords
{
    protected static string $resource = WilayahResource::class;

    public function getSubheading(): ?string
    {
        if (auth()->user()?->adalahAdmin()) {
            return 'Bagan wilayah dari Desa sampai Dasawisma. Cari nama atau saring satu jenjang untuk memeriksa kelengkapan data.';
        }

        return 'Bagan wilayah dalam lingkup tanggung jawab Anda. Hanya Admin Desa yang dapat mengubah susunan wilayah.';
    }

    public function getBreadcrumb(): ?string
    {
        return 'Bagan Struktur';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.wilayah.bagan')
                ->viewData(fn (): array => BaganWilayah::data()),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(fn (): bool => WilayahResource::canCreate()),
        ];
    }
}
