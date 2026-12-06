<?php

namespace App\Filament\Resources\Peristiwas\Schemas;

use App\Filament\Resources\Peristiwas\PeristiwaResource;
use App\Models\Anggota;
use App\Models\Peristiwa;
use App\Support\Pilihan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PeristiwaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Peristiwa')
                    ->columns(2)
                    ->schema([
                        Select::make('keluarga_id')
                            ->label('Keluarga')
                            ->options(fn (): array => PeristiwaResource::pilihanKeluarga())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn (Set $set) => $set('anggota_id', null)),

                        Select::make('anggota_id')
                            ->label('Ibu atau anggota yang bersangkutan')
                            ->options(fn (Get $get): array => Anggota::query()
                                ->where('keluarga_id', $get('keluarga_id'))
                                ->orderBy('urutan')
                                ->pluck('nama', 'id')
                                ->all())
                            ->searchable()
                            ->helperText('Pilih untuk kehamilan dan kelahiran. Untuk kematian bayi, isi nama di bawah.'),

                        Select::make('jenis')
                            ->label('Jenis peristiwa')
                            ->options(Peristiwa::JENIS)
                            ->required(),

                        DatePicker::make('tanggal')
                            ->label('Tanggal peristiwa')
                            ->required()
                            ->maxDate(now())
                            ->displayFormat('d/m/Y'),
                    ]),

                Section::make('Bila peristiwanya kelahiran')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('nama_bayi')->label('Nama bayi')->maxLength(100),
                        Select::make('jenis_kelamin_bayi')
                            ->label('Jenis kelamin bayi')
                            ->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        Toggle::make('akte_kelahiran')->label('Bayi sudah mempunyai akte kelahiran'),
                    ]),

                Section::make('Bila peristiwanya kematian')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextInput::make('nama_meninggal')->label('Nama yang meninggal')->maxLength(100),
                        Select::make('status_meninggal')
                            ->label('Status yang meninggal')
                            ->options(Pilihan::statusMeninggal()),
                        Select::make('jenis_kelamin_meninggal')
                            ->label('Jenis kelamin yang meninggal')
                            ->options(['L' => 'Laki-laki', 'P' => 'Perempuan']),
                        TextInput::make('sebab_meninggal')->label('Sebab meninggal')->maxLength(100),
                    ]),

                Textarea::make('keterangan')
                    ->label('Keterangan tambahan')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }
}
