<?php

namespace App\Filament\Resources\Keluargas\Pages;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Support\FormKeluarga;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateKeluarga extends CreateRecord
{
    protected static string $resource = KeluargaResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * Simpan dan batal dirender oleh kaki wizard, bukan di bawah formulir.
     *
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    protected function beforeCreate(): void
    {
        KeluargaResource::pastikanTidakTerkunci();
    }

    /**
     * Pilihan Dasawisma pada formulir sudah dibatasi, tetapi permintaan tetap
     * diperiksa di server agar id di luar lingkup tidak dapat disisipkan.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $id = (int) ($data['dasawisma_id'] ?? 0);

        abort_unless(auth()->user()?->bolehMelihatDasawisma($id), 403);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return FormKeluarga::buat($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data keluarga sudah tersimpan';
    }
}
