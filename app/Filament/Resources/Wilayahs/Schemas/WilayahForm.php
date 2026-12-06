<?php

namespace App\Filament\Resources\Wilayahs\Schemas;

use App\Models\Wilayah;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class WilayahForm
{
    /** Jenjang induk yang sah untuk setiap jenjang wilayah. */
    private const INDUK = [
        'DUSUN' => 'DESA',
        'RW' => 'DUSUN',
        'RT' => 'RW',
        'DASAWISMA' => 'RT',
    ];

    /** Jenjang anak yang sah di bawah satu jenjang, misalnya DESA menjadi DUSUN. */
    public static function bawahanDari(string $tingkat): ?string
    {
        return array_flip(self::INDUK)[$tingkat] ?? null;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tingkat')
                    ->label('Jenjang wilayah')
                    ->options([
                        'DESA' => 'Desa',
                        'DUSUN' => 'Dusun',
                        'RW' => 'RW',
                        'RT' => 'RT',
                        'DASAWISMA' => 'Dasawisma',
                    ])
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('induk_id', null))
                    ->helperText('Jenjang desa hanya boleh ada satu dan tidak memiliki induk.'),

                Select::make('induk_id')
                    ->label('Wilayah induk')
                    ->options(function (Get $get): array {
                        $tingkatInduk = self::INDUK[$get('tingkat')] ?? null;
                        if (! $tingkatInduk) {
                            return [];
                        }

                        return Wilayah::query()
                            ->where('tingkat', $tingkatInduk)
                            ->orderBy('nama')
                            ->get()
                            ->mapWithKeys(fn (Wilayah $w) => [$w->id => $w->namaLengkap()])
                            ->all();
                    })
                    ->searchable()
                    ->required(fn (Get $get): bool => filled(self::INDUK[$get('tingkat')] ?? null))
                    ->visible(fn (Get $get): bool => filled(self::INDUK[$get('tingkat')] ?? null)),

                TextInput::make('nama')
                    ->label('Nama wilayah')
                    ->required()
                    ->maxLength(100)
                    ->helperText('Contoh: Krajan, RW 01, RT 02, atau Melati.'),
            ]);
    }
}
