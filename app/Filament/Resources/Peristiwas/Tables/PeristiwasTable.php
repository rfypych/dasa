<?php

namespace App\Filament\Resources\Peristiwas\Tables;

use App\Models\Peristiwa;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PeristiwasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('tanggal', 'desc')
            ->searchPlaceholder('Cari nama keluarga, bayi, atau keterangan')
            ->columns([
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('jenis')
                    ->label('Jenis peristiwa')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Peristiwa::JENIS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'KEMATIAN' => 'danger',
                        'HAMIL', 'MELAHIRKAN', 'KELAHIRAN' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('keluarga.nama_kepala')
                    ->label('Keluarga')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('anggota.nama')
                    ->label('Ibu atau anggota')
                    ->placeholder('-'),

                TextColumn::make('nama_bayi')
                    ->label('Nama bayi')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('nama_meninggal')
                    ->label('Nama yang meninggal')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->placeholder('-')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('jenis')
                    ->label('Jenis peristiwa')
                    ->options(Peristiwa::JENIS),

                SelectFilter::make('keluarga_id')
                    ->label('Keluarga')
                    ->relationship('keluarga', 'nama_kepala')
                    ->searchable(),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->label('Hapus yang dipilih'),
                ]),
            ])
            ->emptyStateHeading('Belum ada peristiwa yang dicatat')
            ->emptyStateDescription('Catat kehamilan, kelahiran, dan kematian agar rekap ibu dan anak akurat.')
            ->emptyStateIcon(Heroicon::OutlinedHeart);
    }
}
