<?php

namespace App\Filament\Resources\Keluargas\Pages;

use App\Filament\Pages\EksporWorkbook;
use App\Filament\Pages\RekapDasawisma;
use App\Filament\Resources\Keluargas\KeluargaResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListKeluargas extends ListRecords
{
    protected static string $resource = KeluargaResource::class;

    public function getSubheading(): ?string
    {
        return 'Data keluarga yang menjadi dasar seluruh sheet dan rekap workbook Dasawisma. Ketuk satu baris untuk membuka rinciannya.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah keluarga')
                ->visible(fn (): bool => KeluargaResource::canCreate()),

            Action::make('rekap')
                ->label('Lihat rekap')
                ->icon(Heroicon::OutlinedChartBar)
                ->color('gray')
                ->url(fn (): string => RekapDasawisma::getUrl()),

            Action::make('ekspor')
                ->label('Ekspor workbook')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->visible(fn (): bool => (bool) auth()->user()?->adalahPengurus())
                ->url(fn (): string => EksporWorkbook::getUrl()),
        ];
    }
}
