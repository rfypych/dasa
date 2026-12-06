<?php

namespace App\Filament\Resources\Wilayahs\Tables;

use App\Filament\Resources\Wilayahs\WilayahResource;
use App\Models\Wilayah;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class WilayahsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('id')
            ->searchPlaceholder('Cari nama wilayah')
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama wilayah')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('tingkat')
                    ->label('Jenjang')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'DESA' => 'Desa',
                        'DUSUN' => 'Dusun',
                        'RW' => 'RW',
                        'RT' => 'RT',
                        'DASAWISMA' => 'Dasawisma',
                        default => $state,
                    })
                    ->color(fn (string $state): string => $state === 'DASAWISMA' ? 'success' : 'gray'),

                TextColumn::make('induk_id')
                    ->label('Wilayah induk')
                    ->getStateUsing(fn (Wilayah $record): string => $record->induk?->namaRingkas() ?? '-')
                    ->tooltip(fn (Wilayah $record): ?string => $record->induk?->namaLengkap()),

                TextColumn::make('keluarga_count')
                    ->label('Keluarga')
                    ->numeric()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('tingkat')
                    ->label('Jenjang')
                    ->options([
                        'DESA' => 'Desa',
                        'DUSUN' => 'Dusun',
                        'RW' => 'RW',
                        'RT' => 'RT',
                        'DASAWISMA' => 'Dasawisma',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (Wilayah $record): bool => WilayahResource::canEdit($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Hapus yang dipilih'),
                ])->visible(fn (): bool => (bool) auth()->user()?->adalahAdmin()),
            ])
            ->emptyStateHeading('Belum ada wilayah')
            ->emptyStateDescription('Tambahkan Dusun, RW, RT, lalu Dasawisma sesuai jenjangnya.');
    }
}
