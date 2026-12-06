<?php

namespace App\Filament\Resources\Wilayahs\Pages;

use App\Filament\Resources\Wilayahs\WilayahResource;
use App\Models\Wilayah;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditWilayah extends EditRecord
{
    protected static string $resource = WilayahResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Jenjang tidak boleh diubah bila sudah memiliki turunan. Tanpa aturan ini
     * Dusun yang sudah berisi RW dapat berubah menjadi RT dan hierarki rusak.
     */
    protected function beforeSave(): void
    {
        /** @var Wilayah $wilayah */
        $wilayah = $this->getRecord();
        $tingkatBaru = $this->data['tingkat'] ?? $wilayah->tingkat;

        if ($tingkatBaru !== $wilayah->tingkat && $wilayah->anak()->exists()) {
            throw ValidationException::withMessages([
                'data.tingkat' => 'Jenjang tidak dapat diubah karena wilayah ini masih memiliki wilayah turunan. Pindahkan atau hapus turunannya lebih dulu.',
            ]);
        }
    }
}
