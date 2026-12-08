<?php

namespace App\Filament\Resources\Keluargas\Schemas;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Models\Keluarga;
use App\Models\Peristiwa;
use App\Models\Wilayah;
use App\Support\KelengkapanKeluarga;
use App\Support\Panduan;
use App\Support\Pilihan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View as KomponenView;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class KeluargaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                KomponenView::make('filament.keluarga.kelengkapan')
                    ->viewData(fn (Get $get): array => [
                        'kelengkapan' => KelengkapanKeluarga::dari([
                            'dasawisma_id' => $get('dasawisma_id'),
                            'nama_kepala' => $get('nama_kepala'),
                            'anggota' => $get('anggota') ?? [],
                            'makanan_pokok' => $get('makanan_pokok'),
                            'sumber_air' => $get('sumber_air'),
                            'jenis_jamban' => $get('jenis_jamban'),
                            'kriteria_rumah' => $get('kriteria_rumah'),
                            'hatinya' => $get('hatinya') ?? [],
                            'industri' => $get('industri') ?? [],
                            'peristiwa' => $get('peristiwa') ?? [],
                        ]),
                    ])
                    ->columnSpanFull(),

                Wizard::make([
                    static::langkahKeluarga(),
                    static::langkahAnggota(),
                    static::langkahRumah(),
                    static::langkahPekarangan(),
                    static::langkahPeristiwa(),
                ])
                    ->persistStepInQueryString()
                    // Tombol simpan dan batal hidup di kaki wizard supaya
                    // keduanya hanya tampil pada langkah yang tepat.
                    ->cancelAction(view('filament.wizard.batal', [
                        'url' => KeluargaResource::getUrl('index'),
                    ]))
                    ->submitAction(view('filament.wizard.simpan', [
                        'url' => KeluargaResource::getUrl('index'),
                    ]))
                    ->columnSpanFull(),
            ]);
    }

    /* ---------------- Bagian A: keluarga dan wilayah ---------------- */

    private static function langkahKeluarga(): Step
    {
        return Step::make('Keluarga')
            ->description('Bagian A')
            ->icon(Heroicon::OutlinedHome)
            ->columns(2)
            ->schema([
                static::wismaLangkah(0),

                Select::make('dasawisma_id')
                    ->label('Kelompok Dasawisma')
                    ->options(fn (): array => static::pilihanDasawisma())
                    ->searchable()
                    ->preload()
                    ->required()
                    // Kader hanya membina satu kelompok, jadi pilihannya sudah
                    // terisi agar mereka tidak perlu memilih ulang setiap kali.
                    ->default(fn (): ?int => auth()->user()?->adalahKader()
                        ? auth()->user()?->dasawisma_id
                        : null)
                    ->helperText('Pilih kelompok Dasawisma tempat keluarga ini didata.'),

                TextInput::make('no_kk')
                    ->label('Nomor Kartu Keluarga')
                    ->helperText('16 angka. Boleh dikosongkan bila KK belum ada.')
                    ->inputMode('numeric')
                    ->maxLength(16)
                    ->rule('regex:/^\d{16}$/')
                    ->unique(ignoreRecord: true)
                    ->validationMessages([
                        'regex' => 'Nomor KK harus terdiri dari tepat 16 angka.',
                        'unique' => 'Nomor KK ini sudah dipakai keluarga lain.',
                    ]),

                TextInput::make('nama_kepala')
                    ->label('Nama kepala keluarga')
                    ->required()
                    ->maxLength(100)
                    ->helperText('Tulis persis seperti pada Kartu Keluarga.'),

                TextInput::make('jumlah_kk')
                    ->label('Jumlah KK dalam rumah ini')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(20)
                    ->default(1)
                    ->required()
                    ->helperText('Biasanya 1. Isi lebih dari 1 bila satu rumah dihuni beberapa kartu keluarga.'),

                TextInput::make('alamat')
                    ->label('Alamat rumah')
                    ->maxLength(255)
                    ->helperText('Contoh: RT 01, Dusun Krajan.')
                    ->columnSpanFull(),
            ]);
    }

    /* ---------------- Bagian B dan C: anggota dan kegiatan ---------------- */

    private static function langkahAnggota(): Step
    {
        return Step::make('Anggota')
            ->description('Bagian B dan C')
            ->icon(Heroicon::OutlinedUsers)
            ->schema([
                static::wismaLangkah(1),

                Repeater::make('anggota')
                    ->label('Anggota keluarga')
                    ->addActionLabel('Tambah anggota keluarga')
                    ->minItems(1)
                    ->defaultItems(1)
                    ->collapsible()
                    ->itemLabel(fn (array $state): string => filled($state['nama'] ?? null)
                        ? $state['nama']
                        : 'Anggota baru')
                    ->schema([
                        Section::make('Identitas')
                            ->compact()
                            ->columns(2)
                            ->schema([
                                TextInput::make('nama')
                                    ->label('Nama lengkap')
                                    ->required()
                                    ->maxLength(100)
                                    ->autocomplete(false),

                                TextInput::make('nik')
                                    ->label('NIK')
                                    ->helperText('16 angka. Boleh dikosongkan, misalnya untuk anak yang belum punya NIK.')
                                    ->inputMode('numeric')
                                    ->maxLength(16)
                                    ->rule('regex:/^\d{16}$/')
                                    ->validationMessages(['regex' => 'NIK harus terdiri dari tepat 16 angka.']),

                                TextInput::make('no_registrasi')
                                    ->label('Nomor registrasi')
                                    ->maxLength(50),

                                Select::make('jabatan_pkk')
                                    ->label('Jabatan dalam PKK')
                                    ->options(Pilihan::opsi(Pilihan::jabatanPkk()))
                                    ->searchable(),

                                Select::make('jenis_kelamin')
                                    ->label('Jenis kelamin')
                                    ->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])
                                    ->default('L')
                                    ->required(),

                                TextInput::make('tempat_lahir')
                                    ->label('Tempat lahir')
                                    ->maxLength(100),

                                DatePicker::make('tanggal_lahir')
                                    ->label('Tanggal lahir')
                                    ->required()
                                    ->maxDate(now())
                                    ->displayFormat('d/m/Y')
                                    ->helperText('Dipakai menghitung balita, wanita usia subur, dan lanjut usia.'),

                                Select::make('status_perkawinan')
                                    ->label('Status perkawinan')
                                    ->options(Pilihan::opsi(Pilihan::statusPerkawinan())),

                                Select::make('status_dalam_keluarga')
                                    ->label('Status dalam keluarga')
                                    ->options(Pilihan::opsi(Pilihan::statusDalamKeluarga()))
                                    ->searchable(),

                                Select::make('agama')
                                    ->label('Agama')
                                    ->options(Pilihan::opsi(Pilihan::agama())),

                                TextInput::make('alamat')
                                    ->label('Alamat')
                                    ->maxLength(255)
                                    ->helperText('Kosongkan bila sama dengan alamat keluarga.'),

                                Toggle::make('berkebutuhan_khusus')
                                    ->label('Berkebutuhan khusus (disabilitas)'),
                            ]),

                        Section::make('Pendidikan dan pekerjaan')
                            ->compact()
                            ->columns(2)
                            ->schema([
                                Select::make('pendidikan')
                                    ->label('Pendidikan terakhir')
                                    ->options(Pilihan::opsi(Pilihan::pendidikan())),

                                TextInput::make('pekerjaan')
                                    ->label('Pekerjaan')
                                    ->maxLength(100)
                                    ->helperText('Contoh: petani, pedagang, ibu rumah tangga, pelajar.'),
                            ]),

                        Section::make('Program PKK yang diikuti')
                            ->compact()
                            ->columns(2)
                            ->collapsible()
                            ->collapsed()
                            ->schema([
                                Toggle::make('akseptor_kb')->label('Akseptor KB'),
                                Select::make('jenis_kb')
                                    ->label('Jenis KB yang dipakai')
                                    ->options(Pilihan::opsi(Pilihan::jenisKb())),

                                Toggle::make('ikut_posyandu')->label('Mengikuti Posyandu'),
                                TextInput::make('frekuensi_posyandu')
                                    ->label('Frekuensi ke Posyandu')
                                    ->maxLength(100)
                                    ->helperText('Contoh: setiap bulan, atau 6 kali setahun.'),

                                Toggle::make('ikut_bkb')->label('Mengikuti Bina Keluarga Balita'),
                                Toggle::make('punya_tabungan')
                                    ->label('Mempunyai tabungan')
                                    ->helperText('Tabungan tidak harus uang di bank; ternak dan tanaman juga dihitung.'),

                                Toggle::make('ikut_kelompok_belajar')->label('Mengikuti kelompok belajar'),
                                TextInput::make('jenis_kelompok_belajar')
                                    ->label('Jenis kelompok belajar')
                                    ->maxLength(100)
                                    ->helperText('Contoh: Paket A, Paket B, Paket C, atau KF.'),

                                Toggle::make('ikut_paud')->label('Mengikuti PAUD atau sejenisnya'),
                                Toggle::make('ikut_koperasi')->label('Mengikuti kegiatan koperasi'),

                                TextInput::make('jenis_koperasi')
                                    ->label('Jenis koperasi')
                                    ->maxLength(100),

                                Toggle::make('ikut_pangan')->label('Mengikuti kegiatan Pangan'),
                                Toggle::make('ikut_sandang')->label('Mengikuti kegiatan Sandang'),
                                Toggle::make('ikut_perencanaan_sehat')->label('Mengikuti kegiatan Perencanaan Sehat'),
                            ]),

                        Section::make('Kegiatan warga (Bagian C)')
                            ->description('Tandai kegiatan yang diikuti anggota ini. Yang tidak diikuti cukup dibiarkan mati.')
                            ->compact()
                            ->columns(2)
                            ->collapsible()
                            ->collapsed()
                            ->schema(static::medanKegiatan()),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /** @return array<int, mixed> */
    private static function medanKegiatan(): array
    {
        $medan = [];

        foreach (Pilihan::kegiatan() as $slug => $label) {
            $medan[] = Toggle::make("kegiatan.{$slug}.ikut")
                ->label($label)
                ->default(false);

            $medan[] = TextInput::make("kegiatan.{$slug}.keterangan")
                ->label('Keterangan: ' . $label)
                ->maxLength(100)
                ->helperText('Boleh dikosongkan.');
        }

        return $medan;
    }

    /* ---------------- Bagian E: keadaan rumah ---------------- */

    private static function langkahRumah(): Step
    {
        return Step::make('Rumah')
            ->description('Bagian E')
            ->icon(Heroicon::OutlinedBuildingOffice2)
            ->columns(2)
            ->schema([
                static::wismaLangkah(2),

                Select::make('makanan_pokok')
                    ->label('Makanan pokok sehari-hari')
                    ->options(Pilihan::opsi(Pilihan::makananPokok())),

                Toggle::make('punya_jamban')->label('Mempunyai jamban keluarga'),

                Select::make('jenis_jamban')
                    ->label('Jenis jamban dan tempat pembuangan akhir tinja')
                    ->options(Pilihan::opsi(Pilihan::jenisJamban())),

                TextInput::make('jumlah_jamban')
                    ->label('Jumlah jamban')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(20),

                Select::make('sumber_air')
                    ->label('Sumber air keluarga')
                    ->options(Pilihan::opsi(Pilihan::sumberAir())),

                Toggle::make('tempat_sampah')->label('Mempunyai tempat pembuangan sampah'),

                Toggle::make('saluran_air_limbah')->label('Mempunyai saluran pembuangan air limbah (SPAL)'),

                Select::make('kriteria_rumah')
                    ->label('Kriteria rumah')
                    ->options(Pilihan::opsi(Pilihan::kriteriaRumah())),

                Toggle::make('ikut_up2k')->label('Mengikuti UP2K (Usaha Peningkatan Pendapatan Keluarga)'),

                TextInput::make('jenis_usaha_up2k')
                    ->label('Jenis usaha UP2K')
                    ->maxLength(100)
                    ->helperText('Contoh: warung, menjahit, catering. Kosongkan bila tidak mengikuti UP2K.'),

                Toggle::make('usaha_kesehatan_lingkungan')
                    ->label('Melakukan usaha kesehatan lingkungan')
                    ->columnSpanFull(),
            ]);
    }

    /* ---------------- Bagian F dan G: pekarangan dan usaha ---------------- */

    private static function langkahPekarangan(): Step
    {
        return Step::make('Pekarangan')
            ->description('Bagian F dan G')
            ->icon(Heroicon::OutlinedSparkles)
            ->schema([
                static::wismaLangkah(3),

                Repeater::make('hatinya')
                    ->label('Hatinya PKK')
                    ->defaultItems(0)
                    ->addActionLabel('Tambah baris Hatinya PKK')
                    ->collapsible()
                    ->itemLabel(fn (array $state): string => filled($state['komoditi'] ?? null)
                        ? $state['komoditi']
                        : 'Komoditi baru')
                    ->schema(static::medanUsaha(Pilihan::kategoriHatinya()))
                    ->columns(3)
                    ->columnSpanFull(),

                Repeater::make('industri')
                    ->label('Industri rumah tangga')
                    ->defaultItems(0)
                    ->addActionLabel('Tambah baris industri rumah tangga')
                    ->collapsible()
                    ->itemLabel(fn (array $state): string => filled($state['komoditi'] ?? null)
                        ? $state['komoditi']
                        : 'Usaha baru')
                    ->schema(static::medanUsaha(Pilihan::kategoriIndustri()))
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    /** @return array<int, mixed> */
    private static function medanUsaha(array $kategori): array
    {
        return [
            Select::make('kategori')
                ->label('Kategori')
                ->options(Pilihan::opsi($kategori)),

            TextInput::make('komoditi')
                ->label('Komoditi')
                ->maxLength(100)
                ->helperText('Contoh: cabai, keripik singkong.'),

            TextInput::make('jumlah')
                ->label('Jumlah atau volume')
                ->maxLength(50)
                ->helperText('Contoh: 10 polibag, 100 ekor, 20 bungkus.'),
        ];
    }

    /* ---------------- Bagian H: peristiwa ---------------- */

    private static function langkahPeristiwa(): Step
    {
        return Step::make('Peristiwa')
            ->description('Bagian H')
            ->icon(Heroicon::OutlinedHeart)
            ->schema([
                static::wismaLangkah(4),

                Repeater::make('peristiwa')
                    ->label('Peristiwa keluarga')
                    ->defaultItems(0)
                    ->addActionLabel('Tambah peristiwa')
                    ->collapsible()
                    ->itemLabel(fn (array $state): string => filled($state['jenis'] ?? null)
                        ? (Peristiwa::JENIS[$state['jenis']] ?? $state['jenis'])
                        : 'Peristiwa baru')
                    ->schema([
                        Section::make('Peristiwa')
                            ->compact()
                            ->columns(2)
                            ->schema([
                                Select::make('jenis')
                                    ->label('Jenis peristiwa')
                                    ->options(Peristiwa::JENIS)
                                    ->required(),

                                Select::make('anggota_indeks')
                                    ->label('Ibu atau anggota yang bersangkutan')
                                    ->options(function (Get $get): array {
                                        $daftar = $get('../../anggota') ?? [];
                                        $hasil = [];
                                        $posisi = 0;
                                        foreach ($daftar as $a) {
                                            $nama = trim((string) ($a['nama'] ?? ''));
                                            $hasil[(string) $posisi] = $nama !== '' ? $nama : 'Anggota belum bernama';
                                            $posisi++;
                                        }
                                        return $hasil;
                                    })
                                    ->searchable()
                                    ->helperText('Pilih untuk peristiwa kehamilan dan kelahiran. Untuk kematian bayi, isi nama di bawah.'),

                                DatePicker::make('tanggal')
                                    ->label('Tanggal peristiwa')
                                    ->required()
                                    ->maxDate(now())
                                    ->displayFormat('d/m/Y'),
                            ]),

                        Section::make('Bila peristiwanya kelahiran')
                            ->compact()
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
                            ->compact()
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
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Pengingat Wisma pada satu langkah wizard.
     *
     * Teks diambil dari App\Support\Panduan agar panduan halaman dan pengingat
     * langkah tidak pernah berbeda. Dirender sebagai komponen di dalam Step
     * supaya tetap tampil setelah pengguna berpindah langkah.
     */
    private static function wismaLangkah(int $indeks): KomponenView
    {
        $daftar = Panduan::langkahKeluarga(auth()->user()?->peran);
        $butir = $daftar[$indeks] ?? ['judul' => '', 'isi' => ''];

        return KomponenView::make('filament.keluarga.wisma-langkah')
            ->viewData([
                'nomor' => $indeks + 1,
                'total' => count($daftar) ?: 5,
                'judul' => $butir['judul'],
                'isi' => $butir['isi'],
            ])
            ->columnSpanFull();
    }

    /** @return array<int|string, string> */
    private static function pilihanDasawisma(): array
    {
        $query = Wilayah::query()->where('tingkat', 'DASAWISMA');
        $daftar = auth()->user()?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereKey($daftar);
        }

        return $query->orderBy('nama')->get()
            ->mapWithKeys(fn (Wilayah $w) => [$w->id => $w->namaLengkap()])
            ->all();
    }
}
