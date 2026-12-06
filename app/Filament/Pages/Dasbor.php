<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Filament\Resources\Peristiwas\PeristiwaResource;
use App\Models\Wilayah;
use Filament\Actions\Action;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;

/**
 * Dasbor utama panel. Enam kartu ringkasan, dua grafik, dan tabel keluarga
 * terbaru disusun dalam tiga kolom pada layar lebar.
 */
class Dasbor extends Dashboard
{
    protected static ?string $title = 'Dasbor';

    public function getSubheading(): ?string
    {
        $pengguna = auth()->user();

        if (! $pengguna) {
            return null;
        }

        $jam = (int) now()->format('G');

        $sapaan = match (true) {
            $jam < 11 => 'Selamat pagi',
            $jam < 15 => 'Selamat siang',
            $jam < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $peran = match ($pengguna->peran) {
            'ADMIN' => 'Admin Desa',
            'PENGURUS' => 'Pengurus PKK',
            'KADER' => 'Kader',
            default => 'Pengguna',
        };

        $wilayah = $pengguna->lingkupWilayah();

        $lingkup = $wilayah
            ? $wilayah->namaLengkap()
            : 'Desa ' . (Wilayah::query()->where('tingkat', 'DESA')->value('nama') ?? 'belum ditentukan');

        $tanggal = now()->locale('id')->translatedFormat('l, j F Y');

        return "{$sapaan}, {$peran}. Ringkasan data {$lingkup} pada {$tanggal}.";
    }

    public function getColumns(): int | array
    {
        return [
            'default' => 1,
            'md' => 2,
            'xl' => 3,
        ];
    }

    protected function getHeaderActions(): array
    {
        $aksi = [];

        if (KeluargaResource::canCreate()) {
            $aksi[] = Action::make('tambahKeluarga')
                ->label('Tambah keluarga')
                ->icon(Heroicon::OutlinedPlusCircle)
                ->url(KeluargaResource::getUrl('create'));
        }

        if (PeristiwaResource::canCreate()) {
            $aksi[] = Action::make('catatPeristiwa')
                ->label('Catat peristiwa')
                ->icon(Heroicon::OutlinedHeart)
                ->color('gray')
                ->url(PeristiwaResource::getUrl('create'));
        }

        return $aksi;
    }
}
