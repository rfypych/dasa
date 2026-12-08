<?php

namespace App\Services;

use App\Exceptions\CadanganTidakSahException;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Cadangan data dalam bentuk berkas SQL biasa.
 *
 * Berkas berisi pernyataan DELETE lalu INSERT untuk tabel data saja, sehingga
 * dapat dipulihkan lewat aplikasi ini maupun diimpor lewat phpMyAdmin. Akun
 * pengguna, riwayat perubahan, draf formulir, dan tabel sistem tidak ikut,
 * supaya pemulihan tidak mengunci admin pada pemasangan tujuan.
 *
 * Pemulihan dijalankan dalam satu transaksi: bila satu pernyataan gagal,
 * seluruh data lama kembali seperti semula.
 */
final class CadanganDataService
{
    public const VERSI_FORMAT = 1;

    /** Baris penanda batas kepala berkas dan isi SQL. */
    public const PENANDA_ISI = '-- @@ISI@@';

    /**
     * Tabel data yang ikut dicadangkan, urut dari induk ke anak.
     *
     * @var array<int, string>
     */
    public const TABEL = [
        'wilayah',
        'periode',
        'pengaturan',
        'keluarga',
        'anggota',
        'peristiwa',
        'hatinya_pkk',
        'industri_rumah_tangga',
        'kegiatan_anggota',
    ];

    public function namaBerkas(?CarbonInterface $waktu = null): string
    {
        return 'dasa-cadangan-'.($waktu ?? now())->format('Y-m-d-His').'.sql';
    }

    /** Folder cadangan otomatis; dapat dipindah lewat DASAWISMA_FOLDER_CADANGAN. */
    public function folder(): string
    {
        $folder = config('dasawisma.folder_cadangan');

        return is_string($folder) && $folder !== ''
            ? $folder
            : storage_path('app/cadangan');
    }

    /** Menulis cadangan ke folder dan mengembalikan jalur berkasnya. */
    public function simpanKe(?string $folder = null): string
    {
        $folder = rtrim($folder ?? $this->folder(), '/\\');
        File::ensureDirectoryExists($folder);

        $jalur = $folder.DIRECTORY_SEPARATOR.$this->namaBerkas();
        File::put($jalur, $this->buat());

        return $jalur;
    }

    /**
     * Berkas cadangan di folder, terbaru lebih dulu.
     *
     * @return array<int, string>
     */
    public function daftarBerkas(?string $folder = null): array
    {
        $folder = rtrim($folder ?? $this->folder(), '/\\');
        $daftar = File::glob($folder.DIRECTORY_SEPARATOR.'dasa-cadangan-*.sql') ?: [];

        usort($daftar, fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));

        return $daftar;
    }

    public function buat(): string
    {
        $baris = [];

        foreach (array_reverse(self::TABEL) as $tabel) {
            $baris[] = 'DELETE FROM `'.$tabel.'`;';
        }

        $jumlah = [];

        foreach (self::TABEL as $tabel) {
            $kolom = Schema::getColumnListing($tabel);
            $daftarKolom = implode(',', array_map(fn (string $nama): string => '`'.$nama.'`', $kolom));
            $isi = DB::table($tabel)->orderBy('id')->get();
            $jumlah[$tabel] = $isi->count();

            foreach ($isi as $catatan) {
                $nilai = array_map(
                    fn (string $nama): string => $this->kutip($catatan->{$nama} ?? null),
                    $kolom
                );

                $baris[] = 'INSERT INTO `'.$tabel.'` ('.$daftarKolom.') VALUES ('.implode(',', $nilai).');';
            }
        }

        $badan = implode("\n", $baris)."\n";

        $kepala = [
            '-- Cadangan data DASA (Pendataan Dasawisma)',
            '-- versi-format: '.self::VERSI_FORMAT,
            '-- mesin: '.DB::connection()->getDriverName(),
            '-- sidik-skema: '.$this->sidikSkema(),
            '-- dibuat: '.now()->toIso8601String(),
            '-- jumlah-baris: '.collect($jumlah)->map(fn (int $n, string $t): string => $t.'='.$n)->implode(','),
            '-- sha256: '.hash('sha256', $badan),
            '-- Pulihkan lewat menu Cadangan & pulihkan, atau impor lewat phpMyAdmin.',
            self::PENANDA_ISI,
            '',
        ];

        return implode("\n", $kepala).$badan;
    }

    /**
     * @return array{baris: array<string, int>, total: int}
     *
     * @throws CadanganTidakSahException
     */
    public function pulihkan(string $isi): array
    {
        $isi = str_replace(["\r\n", "\r"], "\n", $isi);

        if (str_starts_with($isi, "\xEF\xBB\xBF")) {
            $isi = substr($isi, 3);
        }

        [$kepala, $badan, $nomorAwal] = $this->pisahkan($isi);
        $data = $this->uraikanKepala($kepala);

        $versi = $data['versi-format'] ?? 'tidak dikenal';

        if ($versi !== (string) self::VERSI_FORMAT) {
            throw CadanganTidakSahException::versiAsing($versi);
        }

        $mesin = DB::connection()->getDriverName();

        if (($data['mesin'] ?? '') !== $mesin) {
            throw CadanganTidakSahException::mesinBeda($data['mesin'] ?? 'tidak dikenal', $mesin);
        }

        if (! hash_equals($this->sidikSkema(), (string) ($data['sidik-skema'] ?? ''))) {
            throw CadanganTidakSahException::skemaBeda();
        }

        if (! hash_equals((string) ($data['sha256'] ?? ''), hash('sha256', $badan))) {
            throw CadanganTidakSahException::checksumSalah();
        }

        [$pernyataan, $harapan] = $this->periksaIsi($badan, $nomorAwal);

        Schema::disableForeignKeyConstraints();

        try {
            DB::transaction(function () use ($pernyataan, $harapan): void {
                foreach ($pernyataan as $satu) {
                    DB::unprepared($satu);
                }

                foreach ($harapan as $tabel => $jumlah) {
                    if ((int) DB::table($tabel)->count() !== $jumlah) {
                        throw CadanganTidakSahException::jumlahTidakCocok($tabel);
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        return ['baris' => $harapan, 'total' => array_sum($harapan)];
    }

    /**
     * @return array{0: string, 1: string, 2: int}
     */
    private function pisahkan(string $isi): array
    {
        $penanda = self::PENANDA_ISI."\n";
        $posisi = strpos($isi, $penanda);

        if ($posisi === false) {
            throw CadanganTidakSahException::bukanCadangan();
        }

        $kepala = substr($isi, 0, $posisi);

        return [
            $kepala,
            substr($isi, $posisi + strlen($penanda)),
            substr_count($kepala, "\n") + 2,
        ];
    }

    /** @return array<string, string> */
    private function uraikanKepala(string $kepala): array
    {
        $data = [];

        foreach (explode("\n", $kepala) as $baris) {
            if (preg_match('/^-- ([a-z0-9-]+):\s*(.*)$/', $baris, $cocok)) {
                $data[$cocok[1]] = trim($cocok[2]);
            }
        }

        if (! isset($data['versi-format'])) {
            throw CadanganTidakSahException::bukanCadangan();
        }

        return $data;
    }

    /**
     * Periksa isi sebelum menyentuh basis data: hanya DELETE dan INSERT untuk
     * tabel data yang diizinkan, dan seluruh tabel harus disertakan agar
     * pemulihan benar-benar mengganti data, bukan menambah sebagian.
     *
     * @return array{0: array<int, string>, 1: array<string, int>}
     */
    private function periksaIsi(string $badan, int $nomorAwal): array
    {
        $pernyataan = [];
        $dihapus = [];
        $harapan = array_fill_keys(self::TABEL, 0);
        $pola = '/^(?:DELETE FROM `([a-z_]+)`|INSERT INTO `([a-z_]+)` \([^)]*\) VALUES \(.*\));$/';

        foreach (explode("\n", $badan) as $indeks => $baris) {
            $baris = rtrim($baris);

            if ($baris === '' || str_starts_with($baris, '--')) {
                continue;
            }

            if (! preg_match($pola, $baris, $cocok)) {
                throw CadanganTidakSahException::barisTidakSah($nomorAwal + $indeks);
            }

            $hapus = ($cocok[1] ?? '') !== '';
            $tabel = $hapus ? $cocok[1] : $cocok[2];

            if (! in_array($tabel, self::TABEL, true)) {
                throw CadanganTidakSahException::barisTidakSah($nomorAwal + $indeks);
            }

            if ($hapus) {
                $dihapus[$tabel] = true;
            } else {
                $harapan[$tabel]++;
            }

            $pernyataan[] = $baris;
        }

        foreach (self::TABEL as $tabel) {
            if (! isset($dihapus[$tabel])) {
                throw CadanganTidakSahException::tidakLengkap($tabel);
            }
        }

        return [$pernyataan, $harapan];
    }

    /** Sidik susunan kolom tabel data; cadangan hanya sah untuk skema yang sama. */
    private function sidikSkema(): string
    {
        $peta = [];

        foreach (self::TABEL as $tabel) {
            $kolom = Schema::getColumnListing($tabel);
            sort($kolom);
            $peta[$tabel] = $kolom;
        }

        return hash('sha256', (string) json_encode($peta));
    }

    /** Nilai kutipan SQL yang aman untuk mesin basis data yang sedang dipakai. */
    private function kutip(mixed $nilai): string
    {
        if ($nilai === null) {
            return 'NULL';
        }

        $teks = (string) $nilai;

        if (DB::connection()->getDriverName() === 'sqlite') {
            // SQLite tidak mengenal escape backslash, jadi teks dikirim
            // sebagai heksadesimal lalu diubah kembali menjadi teks. Cara ini
            // juga menjaga setiap pernyataan tetap satu baris.
            return "CAST(X'".bin2hex($teks)."' AS TEXT)";
        }

        return "'".strtr($teks, [
            '\\' => '\\\\',
            "'" => "\\'",
            "\n" => '\\n',
            "\r" => '\\r',
            "\0" => '\\0',
            "\x1a" => '\\Z',
        ])."'";
    }
}
