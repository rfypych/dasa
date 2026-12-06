<?php

namespace App\Filament\Resources\Wilayahs\Pages;

use App\Filament\Resources\Wilayahs\WilayahResource;
use App\Support\BaganWilayah;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Livewire\Attributes\Url;

class ListWilayahs extends ListRecords
{
    protected static string $resource = WilayahResource::class;

    #[Url(as: 'tampilan')]
    public string $tampilan = 'bagan';

    public function mount(): void
    {
        parent::mount();

        $this->normalisasiTampilan();
    }

    public function updatedTampilan(): void
    {
        $this->normalisasiTampilan();
    }

    public function tampilkanBagan(): void
    {
        $this->tampilan = 'bagan';
    }

    public function tampilkanDaftar(): void
    {
        $this->tampilan = 'daftar';
    }

    public function getSubheading(): ?string
    {
        if (auth()->user()?->adalahAdmin()) {
            return 'Susun wilayah dari Desa sampai kelompok Dasawisma. Bagan Struktur memperlihatkan cabang, Daftar memudahkan pencarian cepat.';
        }

        return 'Bagan wilayah dalam lingkup tanggung jawab Anda. Hanya Admin Desa yang dapat mengubah susunan wilayah.';
    }

    public function getBreadcrumb(): ?string
    {
        return $this->tampilan === 'bagan' ? 'Bagan Struktur' : 'Daftar';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.wilayah.tampilan')
                ->viewData(fn (): array => [
                    'tampilan' => $this->tampilan,
                    'bolehSusun' => WilayahResource::canCreate(),
                ]),

            View::make('filament.wilayah.bagan')
                ->viewData(fn (): array => BaganWilayah::data())
                ->visible(fn (): bool => $this->tampilan === 'bagan'),

            EmbeddedTable::make()
                ->visible(fn (): bool => $this->tampilan === 'daftar'),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(fn (): bool => WilayahResource::canCreate()),
        ];
    }

    private function normalisasiTampilan(): void
    {
        if (! in_array($this->tampilan, ['bagan', 'daftar'], true)) {
            $this->tampilan = 'bagan';
        }
    }
}
