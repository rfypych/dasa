<?php

namespace App\Filament\Resources\Penggunas\Pages;

use App\Filament\Resources\Penggunas\PenggunaResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditPengguna extends EditRecord
{
    protected static string $resource = PenggunaResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        // Jangan sampai admin terakhir diturunkan perannya dan panel tidak
        // punya satu pun akun yang dapat mengelola pengguna.
        if (
            $record instanceof User
            && $record->adalahAdmin()
            && ($data['peran'] ?? null) !== 'ADMIN'
            && User::where('peran', 'ADMIN')->count() <= 1
        ) {
            throw ValidationException::withMessages([
                'data.peran' => 'Minimal satu akun Admin Desa harus tetap ada.',
            ]);
        }

        if (($data['peran'] ?? null) !== 'KADER') {
            $data['dasawisma_id'] = null;
        }

        if (($data['peran'] ?? null) !== 'PENGURUS') {
            $data['wilayah_id'] = null;
        }

        // Nama pengguna tidak boleh berubah dan kata sandi kosong berarti tetap.
        unset($data['username']);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->label('Hapus akun'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
