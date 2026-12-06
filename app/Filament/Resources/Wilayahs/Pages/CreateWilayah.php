<?php

namespace App\Filament\Resources\Wilayahs\Pages;

use App\Filament\Resources\Wilayahs\Schemas\WilayahForm;
use App\Filament\Resources\Wilayahs\WilayahResource;
use App\Models\Wilayah;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateWilayah extends CreateRecord
{
    protected static string $resource = WilayahResource::class;

    /** Aplikasi hanya mengenal satu desa, yaitu induk teratas seluruh wilayah. */
    protected function beforeCreate(): void
    {
        if (($this->data['tingkat'] ?? null) !== 'DESA') {
            return;
        }

        if (Wilayah::query()->where('tingkat', 'DESA')->exists()) {
            throw ValidationException::withMessages([
                'data.tingkat' => 'Desa sudah ada. Ubah nama desa pada data yang sudah tersedia, bukan menambah desa baru.',
            ]);
        }
    }

    /**
     * Tombol "+ Tambah bawahan" pada pohon wilayah membuka halaman ini dengan
     * ?induk_id=... . Jenjang anak dan induknya langsung terisi sehingga
     * petugas hanya perlu menulis nama wilayah baru.
     */
    public function mount(): void
    {
        parent::mount();

        $indukId = (int) request()->query('induk_id', 0);

        if ($indukId <= 0) {
            return;
        }

        $induk = Wilayah::query()->find($indukId);
        $jenjangAnak = $induk ? WilayahForm::bawahanDari($induk->tingkat) : null;

        if (! $induk || $jenjangAnak === null) {
            return;
        }

        $this->form->fill([
            'tingkat' => $jenjangAnak,
            'induk_id' => $induk->id,
        ]);
    }
}
