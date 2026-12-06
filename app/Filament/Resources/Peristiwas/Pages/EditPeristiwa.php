<?php

namespace App\Filament\Resources\Peristiwas\Pages;

use App\Filament\Resources\Peristiwas\PeristiwaResource;
use App\Models\Peristiwa;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditPeristiwa extends EditRecord
{
    protected static string $resource = PeristiwaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Tanggal lama dan tanggal baru sama-sama diperiksa. Memindahkan peristiwa
     * keluar dari periode terkunci juga berarti mengubah data yang terkunci.
     */
    protected function beforeSave(): void
    {
        /** @var Peristiwa $peristiwa */
        $peristiwa = $this->getRecord();
        $tanggalBaru = $this->data['tanggal'] ?? null;

        if (
            PeristiwaResource::tanggalTerkunci($peristiwa->tanggal)
            || PeristiwaResource::tanggalTerkunci($tanggalBaru)
        ) {
            throw ValidationException::withMessages([
                'data.tanggal' => 'Periode pendataan untuk tanggal ini sedang dikunci. Buka kunci periode di halaman Pengaturan sebelum mengubah peristiwa.',
            ]);
        }
    }
}
