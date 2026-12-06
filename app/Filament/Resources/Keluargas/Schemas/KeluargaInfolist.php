<?php

namespace App\Filament\Resources\Keluargas\Schemas;

use App\Models\Anggota;
use App\Models\Keluarga;
use App\Services\RekapService;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class KeluargaInfolist
{
    /** @var array<int, array<string, int|array>> */
    private static array $ringkasan = [];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Identitas keluarga')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('nama_kepala')
                            ->label('Kepala keluarga')
                            ->weight('bold'),

                        TextEntry::make('no_kk')
                            ->label('Nomor KK')
                            ->copyable()
                            ->placeholder('Belum ada'),

                        TextEntry::make('jumlah_kk')
                            ->label('Jumlah KK dalam rumah')
                            ->suffix(' KK'),

                        TextEntry::make('dasawisma_id')
                            ->label('Kelompok Dasawisma')
                            ->state(fn (Keluarga $record): string => $record->dasawisma?->namaLengkap() ?? '-')
                            ->columnSpan(2),

                        TextEntry::make('status_data')
                            ->label('Status data')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => $state === 'ARSIP' ? 'Arsip' : 'Terdata')
                            ->color(fn (string $state): string => $state === 'ARSIP' ? 'gray' : 'success'),

                        TextEntry::make('alamat')
                            ->label('Alamat rumah')
                            ->placeholder('Belum diisi')
                            ->columnSpanFull(),
                    ]),

                Section::make('Ringkasan keluarga (dihitung otomatis)')
                    ->columnSpanFull()
                    ->description('Angka ini dihitung dari anggota dan peristiwa yang tersimpan, bukan diketik. Angka inilah yang naik ke rekap jenjang di atasnya.')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('ringkasan_anggota')
                            ->label('Anggota')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['jumlah_anggota'] . ' orang'),
                        TextEntry::make('ringkasan_balita')
                            ->label('Balita')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['balita'] . ' anak'),
                        TextEntry::make('ringkasan_pus')
                            ->label('Pasangan usia subur')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['pus'] . ' pasangan'),
                        TextEntry::make('ringkasan_wus')
                            ->label('Wanita usia subur')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['wus'] . ' orang'),
                        TextEntry::make('ringkasan_buta')
                            ->label('3 Buta')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['tiga_buta'] . ' orang'),
                        TextEntry::make('ringkasan_khusus')
                            ->label('Berkebutuhan khusus')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['berkebutuhan_khusus'] . ' orang'),
                        TextEntry::make('ringkasan_hamil')
                            ->label('Ibu hamil')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['ibu_hamil'] . ' orang'),
                        TextEntry::make('ringkasan_menyusui')
                            ->label('Ibu menyusui')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['ibu_menyusui'] . ' orang'),
                        TextEntry::make('ringkasan_lansia')
                            ->label('Lanjut usia')
                            ->state(fn (Keluarga $record): string => static::ringkasan($record)['lansia'] . ' orang'),
                    ]),

                Section::make('Anggota keluarga')
                    ->schema([
                        RepeatableEntry::make('anggota')
                            ->hiddenLabel()
                            ->columns(3)
                            ->schema([
                                TextEntry::make('nama')
                                    ->label('Nama')
                                    ->weight('bold'),

                                TextEntry::make('status_dalam_keluarga')
                                    ->label('Status dalam keluarga')
                                    ->placeholder('-'),

                                TextEntry::make('jenis_kelamin')
                                    ->label('Jenis kelamin')
                                    ->formatStateUsing(fn (string $state): string => $state === 'P' ? 'Perempuan' : 'Laki-laki'),

                                TextEntry::make('tanggal_lahir')
                                    ->label('Tanggal lahir')
                                    ->date('d/m/Y')
                                    ->placeholder('-'),

                                TextEntry::make('umur')
                                    ->label('Umur')
                                    ->state(fn (Anggota $record): string => $record->umurPada(now()) !== null
                                        ? $record->umurPada(now()) . ' tahun'
                                        : '-'),

                                TextEntry::make('nik')
                                    ->label('NIK')
                                    ->placeholder('Belum ada'),

                                TextEntry::make('pendidikan')
                                    ->label('Pendidikan')
                                    ->placeholder('-'),

                                TextEntry::make('pekerjaan')
                                    ->label('Pekerjaan')
                                    ->placeholder('-'),

                                TextEntry::make('berkebutuhan_khusus')
                                    ->label('Berkebutuhan khusus')
                                    ->badge()
                                    ->formatStateUsing(fn (bool $state): string => $state ? 'Ya' : 'Tidak')
                                    ->color(fn (bool $state): string => $state ? 'warning' : 'gray'),

                                TextEntry::make('kegiatan_warga')
                                    ->label('Kegiatan warga yang diikuti')
                                    ->state(fn (Anggota $record): string => filled($record->daftarKegiatanIkut())
                                        ? implode(', ', $record->daftarKegiatanIkut())
                                        : 'Belum ada')
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Section::make('Keadaan rumah dan kegiatan keluarga')
                    ->columns(3)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        TextEntry::make('makanan_pokok')->label('Makanan pokok')->placeholder('-'),
                        TextEntry::make('punya_jamban')->label('Punya jamban')->formatStateUsing(fn (?bool $state): string => $state ? 'Ya' : 'Tidak'),
                        TextEntry::make('jenis_jamban')->label('Jenis jamban')->placeholder('-'),
                        TextEntry::make('jumlah_jamban')->label('Jumlah jamban')->placeholder('-'),
                        TextEntry::make('sumber_air')->label('Sumber air')->placeholder('-'),
                        TextEntry::make('tempat_sampah')->label('Tempat sampah')->formatStateUsing(fn (?bool $state): string => $state ? 'Ada' : 'Tidak ada'),
                        TextEntry::make('saluran_air_limbah')->label('SPAL')->formatStateUsing(fn (?bool $state): string => $state ? 'Ada' : 'Tidak ada'),
                        TextEntry::make('kriteria_rumah')->label('Kriteria rumah')->placeholder('-'),
                        TextEntry::make('ikut_up2k')->label('Ikut UP2K')->formatStateUsing(fn (?bool $state): string => $state ? 'Ya' : 'Tidak'),
                        TextEntry::make('jenis_usaha_up2k')->label('Jenis usaha UP2K')->placeholder('-'),
                        TextEntry::make('usaha_kesehatan_lingkungan')->label('Usaha kesehatan lingkungan')->formatStateUsing(fn (?bool $state): string => $state ? 'Ya' : 'Tidak'),
                    ]),

                Section::make('Hatinya PKK')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        RepeatableEntry::make('hatinyaPkk')
                            ->hiddenLabel()
                            ->columns(3)
                            ->schema([
                                TextEntry::make('kategori')->label('Kategori')->placeholder('-'),
                                TextEntry::make('komoditi')->label('Komoditi')->placeholder('-'),
                                TextEntry::make('jumlah')->label('Jumlah atau volume')->placeholder('-'),
                            ])
                            ->placeholder('Belum ada tanaman, ternak, atau ikan yang dicatat.'),
                    ]),

                Section::make('Industri rumah tangga')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        RepeatableEntry::make('industriRumahTangga')
                            ->hiddenLabel()
                            ->columns(3)
                            ->schema([
                                TextEntry::make('kategori')->label('Kategori')->placeholder('-'),
                                TextEntry::make('komoditi')->label('Komoditi')->placeholder('-'),
                                TextEntry::make('jumlah')->label('Jumlah atau volume')->placeholder('-'),
                            ])
                            ->placeholder('Belum ada usaha rumah tangga yang dicatat.'),
                    ]),

                Section::make('Peristiwa ibu, bayi, dan balita')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        RepeatableEntry::make('peristiwa')
                            ->hiddenLabel()
                            ->columns(3)
                            ->schema([
                                TextEntry::make('jenis')
                                    ->label('Jenis peristiwa')
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => \App\Models\Peristiwa::JENIS[$state] ?? $state),
                                TextEntry::make('tanggal')->label('Tanggal')->date('d/m/Y'),
                                TextEntry::make('anggota.nama')->label('Ibu atau anggota')->placeholder('-'),
                                TextEntry::make('nama_bayi')->label('Nama bayi')->placeholder('-'),
                                TextEntry::make('nama_meninggal')->label('Nama yang meninggal')->placeholder('-'),
                                TextEntry::make('keterangan')->label('Keterangan')->placeholder('-')->columnSpanFull(),
                            ])
                            ->placeholder('Belum ada peristiwa yang dicatat.'),
                    ]),
            ]);
    }

    /** @return array<string, mixed> */
    private static function ringkasan(Keluarga $keluarga): array
    {
        return static::$ringkasan[$keluarga->id] ??= RekapService::untukTanggal()->ringkasanKeluarga($keluarga);
    }
}
