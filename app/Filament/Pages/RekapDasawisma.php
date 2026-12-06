<?php

namespace App\Filament\Pages;

use App\Models\Wilayah;
use App\Services\RekapService;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/**
 * Rekap berjenjang mengikuti susunan wilayah PKK: Desa, Dusun, RW, RT,
 * Dasawisma, lalu keluarga. Satu halaman dapat menampilkan rekap pada jenjang
 * mana pun; barisnya adalah unit tepat di bawah jenjang yang dipilih.
 *
 * Angka tidak pernah disimpan. Setiap kali halaman dimuat, RekapService
 * menghitung ulang dari keluarga dan anggota yang tersimpan, sehingga rekap
 * RT, RW, Dusun, dan Desa selalu berasal dari data yang sama.
 */
class RekapDasawisma extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Rekap';

    protected static string | \UnitEnum | null $navigationGroup = 'Laporan';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Rekap berjenjang';

    protected static ?string $slug = 'rekap';

    protected string $view = 'filament.pages.rekap-dasawisma';

    public string $tingkat = 'DESA';

    public ?int $wilayahId = null;

    private const JENJANG = [
        'DESA' => 'Desa',
        'DUSUN' => 'Dusun',
        'RW' => 'RW',
        'RT' => 'RT',
        'DASAWISMA' => 'Dasawisma',
    ];

    private const URUTAN = [
        'DESA' => 0,
        'DUSUN' => 1,
        'RW' => 2,
        'RT' => 3,
        'DASAWISMA' => 4,
    ];

    public function mount(): void
    {
        $pengguna = auth()->user();

        if ($pengguna?->adalahKader()) {
            $this->tingkat = 'DASAWISMA';
            $this->wilayahId = $pengguna->dasawisma_id;
            return;
        }

        if ($pengguna?->adalahPengurus() && $pengguna->wilayah) {
            $this->tingkat = $pengguna->wilayah->tingkat;
            $this->wilayahId = $pengguna->wilayah->id;
            return;
        }

        $this->tingkat = 'DESA';
        $this->wilayahId = Wilayah::query()->where('tingkat', 'DESA')->value('id');
    }

    public function updatedTingkat(): void
    {
        $pilihan = $this->pilihanWilayah();

        // Utamakan wilayah yang sudah memiliki unit di bawahnya agar rekap
        // tidak langsung terbuka pada dusun yang masih kosong.
        $this->wilayahId = $pilihan->keys()->first();

        foreach ($pilihan->keys() as $id) {
            $wilayah = Wilayah::find($id);

            if ($wilayah && $wilayah->idDasawismaDiBawahnya() !== []) {
                $this->wilayahId = $id;
                break;
            }
        }
    }

    public function getTitle(): string
    {
        return 'Rekap ' . (self::JENJANG[$this->tingkat] ?? 'Dasawisma');
    }

    public function getSubheading(): ?string
    {
        return 'Pilih jenjang dan wilayah. Baris berisi unit tepat di bawahnya, lalu baris jumlah seluruh cakupan.';
    }

    /** @return array<string, string> */
    public function pilihanTingkat(): array
    {
        $pengguna = auth()->user();

        if ($pengguna?->adalahKader()) {
            return ['DASAWISMA' => 'Dasawisma'];
        }

        if ($pengguna?->adalahPengurus() && $pengguna->wilayah) {
            $mulai = self::URUTAN[$pengguna->wilayah->tingkat] ?? 0;

            return array_filter(
                self::JENJANG,
                fn (string $label, string $kunci): bool => (self::URUTAN[$kunci] ?? 0) >= $mulai,
                ARRAY_FILTER_USE_BOTH
            );
        }

        return self::JENJANG;
    }

    /** @return Collection<int, string> */
    public function pilihanWilayah(): Collection
    {
        $pengguna = auth()->user();

        if ($pengguna?->adalahKader()) {
            return Wilayah::query()
                ->whereKey($pengguna->dasawisma_id ?? 0)
                ->get()
                ->mapWithKeys(fn (Wilayah $w): array => [$w->id => $w->namaLengkap()]);
        }

        if ($pengguna?->adalahPengurus() && $pengguna->wilayah) {
            return collect($pengguna->wilayah->keturunan())
                ->where('tingkat', $this->tingkat)
                ->sortBy('nama')
                ->mapWithKeys(fn (Wilayah $w): array => [$w->id => $w->namaLengkap()]);
        }

        return Wilayah::query()
            ->where('tingkat', $this->tingkat)
            ->orderBy('nama')
            ->get()
            ->mapWithKeys(fn (Wilayah $w): array => [$w->id => $w->namaLengkap()]);
    }

    /**
     * @return array{
     *     baris: array<int, array<string, mixed>>,
     *     jumlah: array<string, int>,
     *     bumil: array<string, int>|null,
     *     bumil_baris: array<int, array<string, mixed>>,
     *     root: Wilayah|null,
     *     label_unit: string,
     *     kolom_hitungan: array<int, array{kunci: string, label: string}>,
     *     metrik: array<int, array{kunci: string, label: string}>,
     *     metrik_bumil: array<int, array{kunci: string, label: string}>
     * }
     */
    public function getRekap(): array
    {
        $this->pastikanLingkupSah();

        $metrik = [
            ['kunci' => 'keluarga', 'label' => 'Keluarga'],
            ['kunci' => 'anggota', 'label' => 'Anggota'],
            ['kunci' => 'balita', 'label' => 'Balita'],
            ['kunci' => 'pus', 'label' => 'PUS'],
            ['kunci' => 'wus', 'label' => 'WUS'],
            ['kunci' => 'tiga_buta', 'label' => '3 Buta'],
            ['kunci' => 'berkebutuhan_khusus', 'label' => 'Berkebutuhan khusus'],
            ['kunci' => 'ibu_hamil', 'label' => 'Ibu hamil'],
            ['kunci' => 'ibu_menyusui', 'label' => 'Ibu menyusui'],
            ['kunci' => 'lansia', 'label' => 'Lansia'],
        ];

        $metrikBumil = [
            ['kunci' => 'hamil', 'label' => 'Hamil'],
            ['kunci' => 'melahirkan', 'label' => 'Melahirkan'],
            ['kunci' => 'nifas', 'label' => 'Nifas'],
            ['kunci' => 'ibu_meninggal', 'label' => 'Ibu meninggal'],
            ['kunci' => 'bayi_lahir_laki_laki', 'label' => 'Lahir L'],
            ['kunci' => 'bayi_lahir_perempuan', 'label' => 'Lahir P'],
            ['kunci' => 'akte_ada', 'label' => 'Akte ada'],
            ['kunci' => 'akte_tidak_ada', 'label' => 'Akte tidak'],
            ['kunci' => 'bayi_meninggal_laki_laki', 'label' => 'Bayi mati L'],
            ['kunci' => 'bayi_meninggal_perempuan', 'label' => 'Bayi mati P'],
            ['kunci' => 'balita_meninggal_laki_laki', 'label' => 'Balita mati L'],
            ['kunci' => 'balita_meninggal_perempuan', 'label' => 'Balita mati P'],
        ];

        $root = $this->wilayahId ? Wilayah::find($this->wilayahId) : null;
        $rekap = RekapService::untukTanggal();

        if (! $root) {
            return [
                'baris' => [],
                'jumlah' => [],
                'bumil' => null,
                'bumil_baris' => [],
                'root' => null,
                'label_unit' => 'Wilayah',
                'kolom_hitungan' => [],
                'metrik' => $metrik,
                'metrik_bumil' => $metrikBumil,
            ];
        }

        $kolomHitungan = match ($root->tingkat) {
            'DESA' => [
                ['kunci' => 'jml_rw', 'label' => 'RW'],
                ['kunci' => 'jml_rt', 'label' => 'RT'],
                ['kunci' => 'jml_dasawisma', 'label' => 'Dasawisma'],
            ],
            'DUSUN' => [
                ['kunci' => 'jml_rt', 'label' => 'RT'],
                ['kunci' => 'jml_dasawisma', 'label' => 'Dasawisma'],
            ],
            'RW' => [
                ['kunci' => 'jml_dasawisma', 'label' => 'Dasawisma'],
            ],
            default => [],
        };

        if ($root->tingkat === 'DASAWISMA') {
            $keluarga = $root->keluarga()
                ->where('status_data', 'TERDATA')
                ->orderBy('nama_kepala')
                ->get();

            $baris = $keluarga->map(function ($k) use ($rekap): array {
                return ['nama' => $k->nama_kepala] + $this->barisMetrik($rekap->ringkasanKeluarga($k));
            })->all();

            return [
                'baris' => $baris,
                'jumlah' => $this->barisMetrik($rekap->ringkasanWilayah($root)),
                'bumil' => $rekap->statistikBumil([$root->id]),
                'bumil_baris' => $keluarga->map(fn ($k): array => [
                    'nama' => $k->nama_kepala,
                ] + $rekap->statistikBumilKeluarga($k))->all(),
                'root' => $root,
                'label_unit' => 'Keluarga',
                'kolom_hitungan' => [],
                'metrik' => $metrik,
                'metrik_bumil' => $metrikBumil,
            ];
        }

        $anak = $root->anak()->orderBy('nama')->get();

        $baris = $anak->map(function (Wilayah $w) use ($rekap): array {
            return [
                'nama' => $w->namaLengkapSatu(),
                'jml_rw' => $w->jumlahTurunan('RW'),
                'jml_rt' => $w->jumlahTurunan('RT'),
                'jml_dasawisma' => $w->jumlahTurunan('DASAWISMA'),
            ] + $this->barisMetrik($rekap->ringkasanWilayah($w));
        })->all();

        return [
            'baris' => $baris,
            'jumlah' => [
                'jml_rw' => $root->jumlahTurunan('RW'),
                'jml_rt' => $root->jumlahTurunan('RT'),
                'jml_dasawisma' => $root->jumlahTurunan('DASAWISMA'),
            ] + $this->barisMetrik($rekap->ringkasanWilayah($root)),
            'bumil' => $rekap->statistikBumil($root->idDasawismaDiBawahnya()),
            'bumil_baris' => $anak->map(fn (Wilayah $w): array => [
                'nama' => $w->namaLengkapSatu(),
            ] + $rekap->statistikBumil($w->idDasawismaDiBawahnya()))->all(),
            'root' => $root,
            'label_unit' => match ($root->tingkat) {
                'DESA' => 'Dusun',
                'DUSUN' => 'RW',
                'RW' => 'RT',
                'RT' => 'Dasawisma',
                default => 'Wilayah',
            },
            'kolom_hitungan' => $kolomHitungan,
            'metrik' => $metrik,
            'metrik_bumil' => $metrikBumil,
        ];
    }

    /**
     * Memeriksa ulang lingkup tepat sebelum data dibaca. Properti Livewire
     * dapat diubah dari peramban, jadi pilihan pada layar saja tidak cukup:
     * kader dan pengurus harus tetap terkurung pada wilayahnya masing-masing.
     */
    private function pastikanLingkupSah(): void
    {
        $pengguna = auth()->user();

        if ($pengguna?->adalahKader()) {
            $this->tingkat = 'DASAWISMA';
            $this->wilayahId = $pengguna->dasawisma_id;

            return;
        }

        if ($pengguna?->adalahPengurus() && $pengguna->wilayah) {
            $diizinkan = collect($pengguna->wilayah->keturunan())
                ->where('tingkat', $this->tingkat)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            // Jenjang di luar kewenangan (misalnya Pengurus RT memilih Desa)
            // dikembalikan ke jenjang wilayah tanggung jawabnya.
            if ($diizinkan === []) {
                $this->tingkat = $pengguna->wilayah->tingkat;
                $diizinkan = collect($pengguna->wilayah->keturunan())
                    ->where('tingkat', $this->tingkat)
                    ->pluck('id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();
            }

            if (! in_array((int) $this->wilayahId, $diizinkan, true)) {
                $this->wilayahId = $diizinkan[0] ?? null;
            }

            return;
        }

        // Admin Desa boleh memilih jenjang mana pun, tetapi jenjang yang
        // ditampilkan harus sesuai dengan wilayah yang benar-benar dipilih.
        $root = $this->wilayahId ? Wilayah::find($this->wilayahId) : null;

        if ($root && $root->tingkat !== $this->tingkat) {
            $this->tingkat = $root->tingkat;
        }
    }

    /** @return array<string, int> */
    private function barisMetrik(array $angka): array
    {
        return [
            'keluarga' => (int) $angka['jumlah_krt'],
            'anggota' => (int) $angka['jumlah_anggota'],
            'balita' => (int) $angka['balita'],
            'pus' => (int) $angka['pus'],
            'wus' => (int) $angka['wus'],
            'tiga_buta' => (int) $angka['tiga_buta'],
            'berkebutuhan_khusus' => (int) $angka['berkebutuhan_khusus'],
            'ibu_hamil' => (int) $angka['ibu_hamil'],
            'ibu_menyusui' => (int) $angka['ibu_menyusui'],
            'lansia' => (int) $angka['lansia'],
        ];
    }
}
