<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Aplikasi ini memakai nama pengguna, bukan alamat surel, karena akun kader
 * dibuatkan oleh admin desa dan tidak selalu memiliki surel.
 */
class Login extends BaseLogin
{
    public function getHeading(): string | Htmlable
    {
        return 'Masuk ke Pendataan Dasawisma';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Gunakan nama pengguna dan kata sandi yang diberikan admin desa.';
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('username')
            ->label('Nama pengguna')
            ->required()
            ->autocomplete('username')
            ->autofocus();
    }

    protected function getCredentialsFromFormData(#[\SensitiveParameter] array $data): array
    {
        return [
            'username' => $data['username'],
            'password' => $data['password'],
        ];
    }

    /**
     * Filament bawaan melempar galat ke "data.email", sedangkan formulir
     * panel ini memakai kolom "username". Tanpa penimpaan ini pesan gagal
     * masuk tidak tampil di bawah kolom nama pengguna.
     */
    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.username' => __('auth.failed'),
        ]);
    }
}
