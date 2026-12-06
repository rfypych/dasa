<?php

namespace App\Filament\Resources\Keluargas\Tables;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Models\Keluarga;
use App\Models\Wilayah;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class KeluargasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('nama_kepala')
            ->searchPlaceholder('Cari nama kepala keluarga atau nomor KK')
            ->columns([
                TextColumn::make('nama_kepala')
                    ->label('Kepala keluarga')
                    ->description(fn (Keluarga $record): string => $record->alamat ?: 'Alamat belum diisi')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('no_kk')
                    ->label('Nomor KK')
                    ->searchable()
                    ->copyable()
                    ->placeholder('Belum ada'),

                TextColumn::make('dasawisma_id')
                    ->label('Dasawisma')
                    ->getStateUsing(fn (Keluarga $record): string => $record->dasawisma?->namaRingkas() ?? '-')
                    ->tooltip(fn (Keluarga $record): ?string => $record->dasawisma?->namaLengkap())
                    ->wrap(),

                TextColumn::make('anggota_count')
                    ->label('Anggota')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),

                TextColumn::make('status_data')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'ARSIP' ? 'Arsip' : 'Terdata')
                    ->color(fn (string $state): string => $state === 'ARSIP' ? 'gray' : 'success'),

                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d/m/Y H.i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('dasawisma_id')
                    ->label('Kelompok Dasawisma')
                    ->options(fn (): array => static::pilihanDasawisma()),

                SelectFilter::make('status_data')
                    ->label('Status data')
                    ->options(['TERDATA' => 'Terdata', 'ARSIP' => 'Arsip'])
                    ->default('TERDATA'),

                /*
                 * Kartu ringkasan di dasbor menautkan ke filter ini, misalnya
                 * "Balita" membuka daftar keluarga yang memiliki anggota balita.
                 * Pilihan dibuat di satu tempat agar tautan dan daftar tidak
                 * pernah berbeda arti.
                 */
                SelectFilter::make('kategori')
                    ->label('Kategori anggota')
                    ->options(static::pilihanKategori())
                    ->placeholder('Semua keluarga')
                    ->query(fn (Builder $query, array $data): Builder => static::saringKategori($query, $data['value'] ?? null)),
            ])
            // Baris tabel langsung membuka halaman rincian. Aksi yang mengubah
            // data (ubah, arsipkan, unduh) ada di halaman itu sebagai tombol
            // besar, supaya daftar tetap sempit dan mudah dibaca.
            ->recordUrl(fn (Keluarga $record): string => KeluargaResource::getUrl('view', ['record' => $record]))

            ->toolbarActions([
                BulkAction::make('arsipkanMassal')
                    ->label('Arsipkan yang dipilih')
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => (bool) auth()->user()?->adalahPengurus())
                    ->action(function (Collection $records): void {
                        KeluargaResource::pastikanTidakTerkunci();
                        $jumlah = $records->where('status_data', 'TERDATA')->count();
                        $records->each(function (Keluarga $record): void {
                            abort_unless(
                                auth()->user()?->bolehMelihatDasawisma($record->dasawisma_id),
                                403,
                            );

                            $record->update(['status_data' => 'ARSIP']);
                        });

                        Notification::make()
                            ->success()
                            ->title($jumlah . ' keluarga diarsipkan')
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ])
            ->emptyStateHeading('Belum ada keluarga yang terdata')
            ->emptyStateDescription('Tekan tombol Tambah Keluarga untuk mulai mendata keluarga pertama.');
    }

    /** @return array<int, string> */
    private static function pilihanDasawisma(): array
    {
        $pengguna = auth()->user();
        $query = Wilayah::query()->where('tingkat', 'DASAWISMA');

        if ($pengguna?->adalahKader()) {
            $query->whereKey($pengguna->dasawisma_id ?? 0);
        }

        return $query->orderBy('nama')->get()
            ->mapWithKeys(fn (Wilayah $w) => [$w->id => $w->namaLengkap()])
            ->all();
    }

    /**
     * Pilihan kategori anggota. Dipakai filter dan kartu ringkasan dasbor.
     *
     * @return array<string, string>
     */
    public static function pilihanKategori(): array
    {
        return [
            'balita' => 'Ada balita (di bawah 5 tahun)',
            'wus' => 'Ada wanita usia subur (14–50 tahun)',
            'hamil' => 'Ada ibu hamil atau menyusui',
            'lansia' => 'Ada lanjut usia (60 tahun ke atas)',
        ];
    }

    /**
     * Menyaring keluarga yang memiliki anggota dengan kategori tertentu.
     *
     * Batas usia dihitung pada hari ini, sama seperti kartu ringkasan dan
     * RekapService. Dengan begitu angka pada kartu selalu sama dengan jumlah
     * baris yang muncul setelah kartu ditekan.
     */
    public static function saringKategori(Builder $query, ?string $kategori): Builder
    {
        $hariIni = now();

        return match ($kategori) {
            'balita' => $query->whereHas('anggota', fn (Builder $anggota): Builder => $anggota
                ->where('tanggal_lahir', '>', $hariIni->copy()->subYears(5)->toDateString())),

            'wus' => $query->whereHas('anggota', fn (Builder $anggota): Builder => $anggota
                ->where('jenis_kelamin', 'P')
                ->where('tanggal_lahir', '>', $hariIni->copy()->subYears(51)->toDateString())
                ->where('tanggal_lahir', '<=', $hariIni->copy()->subYears(14)->toDateString())),

            'hamil' => $query->whereHas('peristiwa', fn (Builder $peristiwa): Builder => $peristiwa
                ->whereIn('jenis', ['HAMIL', 'KELAHIRAN', 'MELAHIRKAN'])),

            'lansia' => $query->whereHas('anggota', fn (Builder $anggota): Builder => $anggota
                ->where('tanggal_lahir', '<=', $hariIni->copy()->subYears(60)->toDateString())),

            default => $query,
        };
    }
}
