<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Keluarga;
use App\Models\Wilayah;
use Carbon\Carbon;

/**
 * Mesin rekap. Seluruh angka pada halaman rekap dan pada workbook keluaran
 * dihitung dari data anggota, keluarga, dan peristiwa pada saat diminta.
 * Tidak ada angka rekap yang diketik pengguna atau disimpan sebagai hasil
 * ketikan, sehingga satu perbaikan data memperbaiki seluruh jenjang.
 *
 * Definisi mengikuti sheet cara pengisian pada workbook resmi:
 * WUS adalah perempuan berusia 14 sampai 50 tahun, 3 Buta dihitung pada usia
 * di atas 13 tahun, dan PUS dihitung per rumah yang memiliki perempuan kawin
 * berusia 15 sampai 49 tahun. Balita adalah anak berusia di bawah 5 tahun
 * dan lansia adalah warga berusia 60 tahun ke atas. Khusus 3 Buta, sheet
 * cara pengisian tidak menyebut penandanya, sehingga di sini diturunkan dari
 * isian pendidikan yang bernilai Buta Huruf atau Tidak Sekolah.
 */
class RekapService
{
    public function __construct(private Carbon $acuan) {}

    public static function untukTanggal(?Carbon $acuan = null): static
    {
        return new static($acuan ?? now());
    }

    /** Ringkasan angka untuk satu wilayah mana pun, dihimpun dari seluruh Dasawisma di bawahnya. */
    public function ringkasanWilayah(Wilayah $wilayah): array
    {
        return $this->ringkasanDasawisma($wilayah->idDasawismaDiBawahnya());
    }

    /** Ringkasan angka untuk satu keluarga, memakai definisi yang sama persis dengan rekap berjenjang. */
    public function ringkasanKeluarga(Keluarga $keluarga): array
    {
        $keluarga->loadMissing(['anggota.kegiatan', 'peristiwa', 'hatinyaPkk', 'industriRumahTangga']);

        return $this->akumulasi($keluarga, $this->kerangkaKosong());
    }

    /**
     * @param  array<int>  $dasawismaIds
     */
    public function ringkasanDasawisma(array $dasawismaIds): array
    {
        $keluarga = Keluarga::with(['anggota.kegiatan', 'peristiwa', 'hatinyaPkk', 'industriRumahTangga'])
            ->whereIn('dasawisma_id', $dasawismaIds)
            ->where('status_data', 'TERDATA')
            ->get();

        $r = $this->kerangkaKosong();
        foreach ($keluarga as $k) {
            $r = $this->akumulasi($k, $r);
        }

        return $r;
    }

    /**
     * Statistik untuk sheet Rekap Bumil jenjang RT sampai Desa.
     *
     * Jumlah ibu hamil dan ibu nifas adalah keadaan pada tanggal acuan,
     * diturunkan oleh StatusKehamilan. Jumlah kelahiran dan kematian adalah
     * peristiwa yang terjadi pada bulan dan tahun yang sama dengan tanggal
     * acuan, karena rekap bumil pada workbook resmi disusun per bulan.
     *
     * @param  array<int>  $dasawismaIds
     */
    public function statistikBumil(array $dasawismaIds): array
    {
        $keluarga = Keluarga::with(['anggota', 'peristiwa'])
            ->whereIn('dasawisma_id', $dasawismaIds)
            ->where('status_data', 'TERDATA')
            ->get();

        $s = $this->kerangkaBumilKosong();

        foreach ($keluarga as $k) {
            $satu = $this->statistikBumilKeluarga($k);
            foreach ($s as $kunci => $nilai) {
                $s[$kunci] = $nilai + $satu[$kunci];
            }
        }

        return $s;
    }

    /**
     * Statistik bumil untuk satu keluarga. Dipakai rekap tingkat Dasawisma
     * yang barisnya adalah keluarga, dan dijumlahkan untuk jenjang di atasnya.
     *
     * @return array<string, int>
     */
    public function statistikBumilKeluarga(Keluarga $keluarga): array
    {
        $keluarga->loadMissing(['anggota', 'peristiwa']);

        $s = $this->kerangkaBumilKosong();
        $ibuMelahirkan = [];

        $petaStatus = StatusKehamilan::petaUntukKeluarga($keluarga, $this->acuan);
        foreach ($petaStatus as $st) {
            if ($st['status'] === 'HAMIL') {
                $s['hamil']++;
            }
            if ($st['status'] === 'NIFAS') {
                $s['nifas']++;
            }
        }

        foreach ($keluarga->peristiwa as $p) {
            if (! $p->tanggal->isSameMonth($this->acuan)) {
                continue;
            }
            if (in_array($p->jenis, ['MELAHIRKAN', 'KELAHIRAN'], true)) {
                $ibuMelahirkan[$p->anggota_id ?? ('p'.$p->id)] = true;
                if ($p->jenis_kelamin_bayi === 'L') {
                    $s['bayi_lahir_laki_laki']++;
                }
                if ($p->jenis_kelamin_bayi === 'P') {
                    $s['bayi_lahir_perempuan']++;
                }
                if ($p->akte_kelahiran === true) {
                    $s['akte_ada']++;
                }
                if ($p->akte_kelahiran === false) {
                    $s['akte_tidak_ada']++;
                }
            } elseif ($p->jenis === 'KEMATIAN') {
                if ($p->status_meninggal === 'IBU') {
                    $s['ibu_meninggal']++;
                } elseif ($p->status_meninggal === 'BAYI') {
                    $p->jenis_kelamin_meninggal === 'L' ? $s['bayi_meninggal_laki_laki']++ : ($p->jenis_kelamin_meninggal === 'P' ? $s['bayi_meninggal_perempuan']++ : null);
                } elseif ($p->status_meninggal === 'BALITA') {
                    $p->jenis_kelamin_meninggal === 'L' ? $s['balita_meninggal_laki_laki']++ : ($p->jenis_kelamin_meninggal === 'P' ? $s['balita_meninggal_perempuan']++ : null);
                }
            }
        }

        $s['melahirkan'] = count($ibuMelahirkan);

        return $s;
    }

    /** Kerangka angka nol, dipakai pemanggil yang perlu menjumlahkan hasil per kelompok. */
    public function ringkasanKosong(): array
    {
        return $this->kerangkaKosong();
    }

    public function statistikBumilKosong(): array
    {
        return $this->kerangkaBumilKosong();
    }

    /** @return array<string, int> */
    private function kerangkaBumilKosong(): array
    {
        return [
            'hamil' => 0, 'melahirkan' => 0, 'nifas' => 0, 'ibu_meninggal' => 0,
            'bayi_lahir_laki_laki' => 0, 'bayi_lahir_perempuan' => 0,
            'akte_ada' => 0, 'akte_tidak_ada' => 0,
            'bayi_meninggal_laki_laki' => 0, 'bayi_meninggal_perempuan' => 0,
            'balita_meninggal_laki_laki' => 0, 'balita_meninggal_perempuan' => 0,
        ];
    }

    private function kerangkaKosong(): array
    {
        return [
            'jumlah_krt' => 0,
            'jumlah_kk' => 0,
            'jumlah_anggota' => 0,
            'laki_laki' => 0,
            'perempuan' => 0,
            'balita' => 0,
            'balita_laki_laki' => 0,
            'balita_perempuan' => 0,
            'pus' => 0,
            'wus' => 0,
            'tiga_buta' => 0,
            'tiga_buta_laki_laki' => 0,
            'tiga_buta_perempuan' => 0,
            'berkebutuhan_khusus' => 0,
            'ibu_hamil' => 0,
            'ibu_menyusui' => 0,
            'lansia' => 0,
            'akseptor_kb' => 0,
            'ikut_posyandu' => 0,
            'ikut_bkb' => 0,
            'punya_tabungan' => 0,
            'ikut_kelompok_belajar' => 0,
            'ikut_paud' => 0,
            'ikut_koperasi' => 0,
            'kk_punya_jamban' => 0,
            'kk_tempat_sampah' => 0,
            'kk_saluran_air_limbah' => 0,
            'kk_ikut_up2k' => 0,
            'kk_usaha_kesehatan_lingkungan' => 0,
            'kk_hatinya' => 0,
            'kk_industri' => 0,
            'per_sumber_air' => [],
            'per_kriteria_rumah' => [],
            'per_makanan_pokok' => [],
            'per_kegiatan' => array_fill_keys(Anggota::KEGIATAN, 0),
        ];
    }

    private function akumulasi(Keluarga $k, array $r): array
    {
        $r['jumlah_krt']++;
        $r['jumlah_kk'] += max(1, (int) ($k->jumlah_kk ?: 1));
        $petaStatus = StatusKehamilan::petaUntukKeluarga($k, $this->acuan);
        $adaPus = false;

        foreach ($k->anggota as $a) {
            $r['jumlah_anggota']++;
            $a->jenis_kelamin === 'L' ? $r['laki_laki']++ : $r['perempuan']++;
            $umur = $a->umurPada($this->acuan);

            if ($umur !== null) {
                if ($umur < 5) {
                    $r['balita']++;
                    $a->jenis_kelamin === 'L' ? $r['balita_laki_laki']++ : $r['balita_perempuan']++;
                }
                if ($umur >= 60) {
                    $r['lansia']++;
                }
                if ($a->jenis_kelamin === 'P' && $umur >= 14 && $umur <= 50) {
                    $r['wus']++;
                }
                if ($a->jenis_kelamin === 'P' && $umur >= 15 && $umur <= 49
                    && str_contains(strtolower((string) $a->status_perkawinan), 'kawin')) {
                    $adaPus = true;
                }
                if ($umur > 13 && in_array(strtolower(trim((string) $a->pendidikan)), ['buta huruf', 'tidak sekolah'], true)) {
                    $r['tiga_buta']++;
                    $a->jenis_kelamin === 'L' ? $r['tiga_buta_laki_laki']++ : $r['tiga_buta_perempuan']++;
                }
            }

            if ($a->akseptor_kb) {
                $r['akseptor_kb']++;
            }
            if ($a->berkebutuhan_khusus) {
                $r['berkebutuhan_khusus']++;
            }
            if ($a->ikut_posyandu) {
                $r['ikut_posyandu']++;
            }
            if ($a->ikut_bkb) {
                $r['ikut_bkb']++;
            }
            if ($a->punya_tabungan) {
                $r['punya_tabungan']++;
            }
            if ($a->ikut_kelompok_belajar) {
                $r['ikut_kelompok_belajar']++;
            }
            if ($a->ikut_paud) {
                $r['ikut_paud']++;
            }
            if ($a->ikut_koperasi) {
                $r['ikut_koperasi']++;
            }

            foreach ($a->kegiatan->where('ikut', true) as $keg) {
                if (isset($r['per_kegiatan'][$keg->kegiatan])) {
                    $r['per_kegiatan'][$keg->kegiatan]++;
                }
            }

            $st = $petaStatus[$a->id] ?? null;
            if ($st) {
                if ($st['status'] === 'HAMIL') {
                    $r['ibu_hamil']++;
                }
                if ($st['menyusui']) {
                    $r['ibu_menyusui']++;
                }
            }
        }

        if ($adaPus) {
            $r['pus']++;
        }
        if ($k->hatinyaPkk->isNotEmpty()) {
            $r['kk_hatinya']++;
        }
        if ($k->industriRumahTangga->isNotEmpty()) {
            $r['kk_industri']++;
        }
        if ($k->punya_jamban) {
            $r['kk_punya_jamban']++;
        }
        if ($k->tempat_sampah) {
            $r['kk_tempat_sampah']++;
        }
        if ($k->saluran_air_limbah) {
            $r['kk_saluran_air_limbah']++;
        }
        if ($k->ikut_up2k) {
            $r['kk_ikut_up2k']++;
        }
        if ($k->usaha_kesehatan_lingkungan) {
            $r['kk_usaha_kesehatan_lingkungan']++;
        }
        if ($k->sumber_air) {
            $r['per_sumber_air'][$k->sumber_air] = ($r['per_sumber_air'][$k->sumber_air] ?? 0) + 1;
        }
        if ($k->kriteria_rumah) {
            $r['per_kriteria_rumah'][$k->kriteria_rumah] = ($r['per_kriteria_rumah'][$k->kriteria_rumah] ?? 0) + 1;
        }
        if ($k->makanan_pokok) {
            $r['per_makanan_pokok'][$k->makanan_pokok] = ($r['per_makanan_pokok'][$k->makanan_pokok] ?? 0) + 1;
        }

        return $r;
    }

    /**
     * Baris-baris Rekap Bumil untuk himpunan Dasawisma: satu baris per
     * peristiwa kelahiran dan kematian, ditambah satu baris per ibu yang
     * sedang hamil, mengikuti kolom sheet Rekap Bumil.
     *
     * @param  array<int>  $dasawismaIds
     * @return array<int, array<string, mixed>>
     */
    public function barisBumil(array $dasawismaIds): array
    {
        $keluarga = Keluarga::with(['anggota', 'peristiwa.anggota'])
            ->whereIn('dasawisma_id', $dasawismaIds)
            ->where('status_data', 'TERDATA')
            ->get();

        $baris = [];
        foreach ($keluarga as $k) {
            $petaStatus = StatusKehamilan::petaUntukKeluarga($k, $this->acuan);
            foreach ($k->peristiwa as $p) {
                if (in_array($p->jenis, ['MELAHIRKAN', 'KELAHIRAN'], true)) {
                    $baris[] = [
                        'keluarga' => $k,
                        'nama_ibu' => $p->anggota?->nama,
                        'nama_suami' => $k->namaSuami(),
                        'status' => 'Melahirkan',
                        'nama_bayi' => $p->nama_bayi,
                        'jenis_kelamin_bayi' => $p->jenis_kelamin_bayi,
                        'tanggal_lahir' => $p->tanggal,
                        'akte_kelahiran' => $p->akte_kelahiran,
                        'nama_meninggal' => null,
                        'status_meninggal' => null,
                        'jenis_kelamin_meninggal' => null,
                        'tanggal_meninggal' => null,
                        'sebab_meninggal' => null,
                        'keterangan' => $p->keterangan,
                    ];
                } elseif ($p->jenis === 'KEMATIAN') {
                    $baris[] = [
                        'keluarga' => $k,
                        'nama_ibu' => $p->anggota?->nama ?? $p->nama_meninggal,
                        'nama_suami' => $k->namaSuami(),
                        'status' => 'Kematian',
                        'nama_bayi' => null,
                        'jenis_kelamin_bayi' => null,
                        'tanggal_lahir' => null,
                        'akte_kelahiran' => null,
                        'nama_meninggal' => $p->nama_meninggal,
                        'status_meninggal' => $p->status_meninggal,
                        'jenis_kelamin_meninggal' => $p->jenis_kelamin_meninggal,
                        'tanggal_meninggal' => $p->tanggal,
                        'sebab_meninggal' => $p->sebab_meninggal,
                        'keterangan' => $p->keterangan,
                    ];
                }
            }
            foreach ($k->anggota->where('jenis_kelamin', 'P') as $a) {
                $st = $petaStatus[$a->id] ?? null;
                if ($st && $st['status'] === 'HAMIL') {
                    $baris[] = [
                        'keluarga' => $k,
                        'nama_ibu' => $a->nama,
                        'nama_suami' => $k->namaSuami(),
                        'status' => 'Hamil',
                        'nama_bayi' => null, 'jenis_kelamin_bayi' => null, 'tanggal_lahir' => null, 'akte_kelahiran' => null,
                        'nama_meninggal' => null, 'status_meninggal' => null, 'jenis_kelamin_meninggal' => null,
                        'tanggal_meninggal' => null, 'sebab_meninggal' => null, 'keterangan' => null,
                    ];
                }
            }
        }

        return $baris;
    }
}
