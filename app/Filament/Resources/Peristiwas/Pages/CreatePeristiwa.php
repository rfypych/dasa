<?php

namespace App\Filament\Resources\Peristiwas\Pages;

use App\Filament\Resources\Peristiwas\PeristiwaResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePeristiwa extends CreateRecord
{
    protected static string $resource = PeristiwaResource::class;

    /** Peristiwa bertanggal di dalam periode terkunci tidak boleh ditambah. */
    protected function beforeCreate(): void
    {
        if (PeristiwaResource::tanggalTerkunci($this->data['tanggal'] ?? null)) {
            throw ValidationException::withMessages([
                'data.tanggal' => 'Periode pendataan untuk tanggal ini sedang dikunci. Buka kunci periode di halaman Pengaturan sebelum menambah peristiwa.',
            ]);
        }
    }
}
