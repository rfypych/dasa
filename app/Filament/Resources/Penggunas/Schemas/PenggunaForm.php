<?php

namespace App\Filament\Resources\Penggunas\Schemas;

use App\Models\User;
use App\Models\Wilayah;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Password;

class PenggunaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama lengkap')
                    ->required()
                    ->maxLength(100),

                TextInput::make('username')
                    ->label('Nama pengguna')
                    ->required()
                    ->regex('/^[A-Za-z0-9._-]+$/')
                    ->validationMessages([
                        'regex' => ':attribute hanya boleh berisi huruf, angka, titik, tanda hubung, dan garis bawah.',
                    ])
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->disabledOn('edit')
                    ->helperText('Dipakai untuk masuk. Setelah akun dibuat, nama pengguna tidak dapat diubah.'),

                TextInput::make('password')
                    ->label('Kata sandi')
                    ->password()
                    ->revealable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->rule(Password::min(8)->letters()->numbers())
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): string => $operation === 'edit'
                        ? 'Kosongkan bila kata sandi tidak ingin diubah. Bila diubah, minimal 8 karakter dan memuat huruf serta angka.'
                        : 'Minimal 8 karakter dan memuat huruf serta angka.'),

                Select::make('peran')
                    ->label('Peran')
                    ->options(User::PERAN)
                    ->default('KADER')
                    ->required()
                    ->live(),

                Select::make('wilayah_id')
                    ->label('Wilayah tanggung jawab')
                    ->options(fn (): array => Wilayah::query()
                        ->whereIn('tingkat', ['DUSUN', 'RW', 'RT'])
                        ->orderBy('tingkat')
                        ->orderBy('nama')
                        ->get()
                        ->mapWithKeys(fn (Wilayah $w) => [$w->id => $w->namaLengkap()])
                        ->all())
                    ->searchable()
                    ->visible(fn (Get $get): bool => $get('peran') === 'PENGURUS')
                    ->helperText('Pengurus dapat mengisi dan merekap wilayah ini beserta turunannya. Kosongkan untuk seluruh desa.'),

                Select::make('dasawisma_id')
                    ->label('Kelompok Dasawisma yang menjadi tanggung jawab')
                    ->options(fn (): array => Wilayah::query()
                        ->where('tingkat', 'DASAWISMA')
                        ->orderBy('nama')
                        ->get()
                        ->mapWithKeys(fn (Wilayah $w) => [$w->id => $w->namaLengkap()])
                        ->all())
                    ->searchable()
                    ->visible(fn (Get $get): bool => $get('peran') === 'KADER')
                    ->required(fn (Get $get): bool => $get('peran') === 'KADER')
                    ->helperText('Akun kader hanya dapat membuka keluarga di kelompok ini.'),
            ]);
    }
}
