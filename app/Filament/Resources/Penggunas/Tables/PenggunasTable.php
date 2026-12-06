<?php

namespace App\Filament\Resources\Penggunas\Tables;

use App\Filament\Resources\Penggunas\PenggunaResource;
use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PenggunasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('name')
            ->searchPlaceholder('Cari nama atau nama pengguna')
            ->columns([
                TextColumn::make('name')
                    ->label('Nama lengkap')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('username')
                    ->label('Nama pengguna')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('peran')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => User::PERAN[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'ADMIN' => 'danger',
                        'PENGURUS' => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('lingkup')
                    ->label('Lingkup tugas')
                    ->getStateUsing(fn (User $record): string => match ($record->peran) {
                        'KADER' => $record->dasawisma?->namaRingkas() ?? 'Belum ditentukan',
                        'PENGURUS' => $record->wilayah?->namaLengkap() ?? 'Seluruh desa',
                        default => 'Seluruh desa',
                    })
                    ->tooltip(fn (User $record): ?string => $record->peran === 'KADER'
                        ? $record->dasawisma?->namaLengkap()
                        : $record->wilayah?->namaLengkap())
                    ->wrap(),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('peran')
                    ->label('Peran')
                    ->options(User::PERAN),

                SelectFilter::make('dasawisma_id')
                    ->label('Kelompok Dasawisma')
                    ->relationship('dasawisma', 'nama')
                    ->searchable(),
            ])
            ->recordUrl(fn (User $record): string => PenggunaResource::getUrl('edit', ['record' => $record]))
            ->toolbarActions([
                BulkActionGroup::make([
                    // Hapus massal wajib memakai aturan canDelete per akun,
                    // supaya akun sendiri atau admin terakhir tidak ikut terhapus.
                    DeleteBulkAction::make()
                        ->label('Hapus yang dipilih')
                        ->authorizeIndividualRecords(),
                ]),
            ])
            ->emptyStateHeading('Belum ada akun pengguna')
            ->emptyStateDescription('Buat akun kader, pengurus, atau admin desa di sini.');
    }
}
