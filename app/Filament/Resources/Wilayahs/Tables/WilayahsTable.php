<?php

namespace App\Filament\Resources\Wilayahs\Tables;

use App\Filament\Resources\Wilayahs\WilayahResource;
use App\Models\Wilayah;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Mode Daftar diselaraskan dengan Bagan Struktur:
 * - aksi "+ Bawahan" langsung pada baris induk untuk Admin Desa,
 * - lima warna jenjang supaya Dusun, RW, dan RT tidak abu-abu seragam,
 * - penanda "Belum ada KK" pada Dasawisma yang belum berisi keluarga.
 */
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
                    ->color(fn (string $state): string => match ($state) {
                        'DESA' => 'primary',
                        'DUSUN' => 'info',
                        'RW' => 'gray',
                        'RT' => 'warning',
                        'DASAWISMA' => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('induk_id')
                    ->label('Wilayah induk')
                    ->getStateUsing(fn (Wilayah $record): string => $record->induk?->namaRingkas() ?? '—')
                    ->tooltip(fn (Wilayah $record): ?string => $record->induk?->namaLengkap()),

                TextColumn::make('keluarga_count')
                    ->label('Keluarga (KK)')
                    ->formatStateUsing(function ($state, Wilayah $record): string {
                        $jumlah = (int) $state;

                        // Hanya Dasawisma yang menampung keluarga langsung.
                        // Jenjang di atasnya cukup ditandai strip agar "0 KK"
                        // tidak disalahartikan sebagai wilayah tanpa warga.
                        if ($record->tingkat !== 'DASAWISMA') {
                            return $jumlah > 0 ? $jumlah.' KK' : '—';
                        }

                        return $jumlah === 0 ? 'Belum ada KK' : $jumlah.' KK';
                    })
                    ->badge(fn ($state, Wilayah $record): bool => $record->tingkat === 'DASAWISMA' && (int) $state === 0)
                    ->color(fn ($state, Wilayah $record): ?string => $record->tingkat === 'DASAWISMA' && (int) $state === 0 ? 'warning' : null)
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
                Action::make('tambahBawahan')
                    ->label('+ Bawahan')
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->color('primary')
                    ->url(fn (Wilayah $record): string => WilayahResource::getUrl('create', [
                        'induk_id' => $record->id,
                    ]))
                    ->visible(fn (Wilayah $record): bool => WilayahResource::canCreate() && $record->tingkat !== 'DASAWISMA'),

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
