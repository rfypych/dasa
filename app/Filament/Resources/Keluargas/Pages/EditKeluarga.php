<?php

namespace App\Filament\Resources\Keluargas\Pages;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Models\Keluarga;
use App\Support\FormKeluarga;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class EditKeluarga extends EditRecord
{
    protected static string $resource = KeluargaResource::class;

    /**
     * Waktu data dibuka pertama kali. Dipakai mendeteksi perubahan oleh
     * pengguna lain sebelum formulir ini disimpan.
     */
    #[Locked]
    public ?string $versiAwal = null;

    /**
     * Simpan dan batal dirender oleh kaki wizard, bukan di bawah formulir.
     *
     * @return array<Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Keluarga $keluarga */
        $keluarga = $this->getRecord();

        $this->versiAwal = $keluarga->updated_at?->toDateTimeString();

        return array_merge($data, FormKeluarga::isi($keluarga));
    }

    protected function beforeSave(): void
    {
        KeluargaResource::pastikanTidakTerkunci();

        $tersimpan = Keluarga::query()
            ->whereKey($this->getRecord()->getKey())
            ->value('updated_at');

        $tersimpan = $tersimpan ? Carbon::parse($tersimpan)->toDateTimeString() : null;

        if ($this->versiAwal !== null && $tersimpan !== $this->versiAwal) {
            throw ValidationException::withMessages([
                'data.nama_kepala' => 'Data keluarga ini sudah diubah pengguna lain sejak formulir dibuka. Muat ulang halaman, lalu ulangi perubahan agar data tidak saling menimpa.',
            ]);
        }
    }

    /** Cegah pemindahan keluarga ke Dasawisma di luar lingkup pengguna. */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $id = (int) ($data['dasawisma_id'] ?? 0);

        abort_unless(auth()->user()?->bolehMelihatDasawisma($id), 403);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Keluarga $record */
        return FormKeluarga::perbarui($record, $data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Perubahan data keluarga sudah tersimpan';
    }
}
