<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Keluarga;
use App\Models\Pengaturan;
use App\Models\Wilayah;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Pengisian workbook resmi TP PKK (31 sheet) dari data aplikasi.
 *
 * Workbook ini pada dasarnya adalah buku satu kelompok Dasawisma: sheet
 * formulirnya menampung satu keluarga, sedangkan sheet rekapnya menampung
 * kelompok itu dan rollup jenjang RT, RW, Dusun, dan Desa di atasnya.
 * Karena itu ekspor selalu berjangkar pada satu kelompok Dasawisma.
 *
 * Aturan pengisian:
 * - Templat asli tidak pernah diubah; yang ditulis adalah salinannya.
 * - Sheet cara pengisian disalin apa adanya dan tidak pernah ditulis.
 * - Kolom kegiatan pada Catatan Keluarga dipetakan menurut LABEL kolomnya,
 *   bukan menurut nomor urut, karena penomoran pada sheet cara pengisian
 *   catatan keluarga tidak konsisten.
 * - Jumlah baris data dibatasi baris JUMLAH pada templat; baris JUMLAH
 *   selalu berisi total seluruh cakupan, bukan hanya baris yang tampil.
 */
class EksporWorkbookService
{
    private RekapService $rekap;

    private Carbon $acuan;

    private Wilayah $dasawisma;

    private ?Wilayah $rt;

    private ?Wilayah $rw;

    private ?Wilayah $dusun;

    private ?Wilayah $desa;

    /** Peta induk_id => anak, dimuat sekali agar penghitungan turunan tidak N+1. */
    private ?array $petaAnak = null;

    /** Cache jumlah keturunan per wilayah dan jenjang. */
    private array $cacheTurunan = [];

    /** Cache ringkasan warga per wilayah agar tiap jenjang tidak dihitung dua kali. */
    private array $cacheRingkasan = [];

    /** Cache statistik ibu dan anak per himpunan Dasawisma. */
    private array $cacheBumil = [];

    /** Ringkasan per Dasawisma dari satu kali pemuatan keluarga. */
    private ?array $ringkasanDasawisma = null;

    private ?array $bumilDasawisma = null;

    /** Cache nilai pengaturan desa yang dipakai berulang pada banyak sheet. */
    private array $cachePengaturan = [];

    private const NAMA_BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    /** Membuat berkas xlsx terisi dan mengembalikan jalur berkas sementaranya. */
    public function buatWorkbook(Wilayah $dasawisma, Carbon $acuan, ?Keluarga $keluargaFokus = null): string
    {
        $this->acuan = $acuan;
        $this->rekap = RekapService::untukTanggal($acuan);
        $this->dasawisma = $dasawisma;
        $this->rt = $dasawisma->induk;
        $this->rw = $this->rt?->induk;
        $this->dusun = $this->rw?->induk;
        $this->desa = $this->dusun?->induk;

        $templat = storage_path('app/templat/kolom-dasawisma.xlsx');
        $wb = IOFactory::load($templat);

        $keluarga = $keluargaFokus
            ?? Keluarga::where('dasawisma_id', $dasawisma->id)
                ->where('status_data', 'TERDATA')
                ->orderBy('nama_kepala')
                ->first();

        if ($keluarga) {
            $keluarga->load(['anggota.kegiatan', 'hatinyaPkk', 'industriRumahTangga', 'peristiwa.anggota']);
            $this->isiFormulirKeluarga($wb, $keluarga);
        }
        $this->isiRekapData($wb);
        $this->isiRekapBumil($wb);

        $keluaran = tempnam(sys_get_temp_dir(), 'workbook-dasawisma-').'.xlsx';
        IOFactory::createWriter($wb, 'Xlsx')->save($keluaran);

        return $keluaran;
    }

    /* ================= Formulir per keluarga ================= */

    private function isiFormulirKeluarga(Spreadsheet $wb, Keluarga $keluarga): void
    {
        $anggotaUtama = $keluarga->anggota->first();
        if ($anggotaUtama) {
            $this->isiDataWarga($wb->getSheetByName('data warga '), $keluarga, $anggotaUtama);
            $this->isiKegiatanWarga($wb->getSheetByName('kegiatan warga'), $anggotaUtama);
        }
        $this->isiDataKeluarga($wb->getSheetByName('data keluarga'), $keluarga);
        $this->isiBarisSederhana($wb->getSheetByName('hatinya pkk'), $keluarga->hatinyaPkk);
        $this->isiBarisSederhana($wb->getSheetByName('industri rumah tangga'), $keluarga->industriRumahTangga);
        $this->isiCatatanKeluarga($wb->getSheetByName('catatan keluarga'), $keluarga);
    }

    private function isiDataWarga(?Worksheet $ws, Keluarga $keluarga, Anggota $a): void
    {
        if (! $ws) {
            return;
        }
        $atur = fn (string $sel, $nilai) => $ws->setCellValue($sel, $nilai);
        $atur('B5', ': '.$this->dasawisma->nama);
        $atur('B6', ': '.$keluarga->nama_kepala);
        $atur('B7', ': '.($a->no_registrasi ?? '-'));
        $atur('B8', ': '.($a->nik ?? '-'));
        $atur('B9', ': '.$a->nama);
        $atur('B10', ': '.($a->jabatan_pkk ?? '-'));
        // Kotak pilihan pada sheet ini berupa teks berisi tanda □; pilihan yang
        // sesuai diganti tandanya menjadi ■, mengikuti cara kader memberi tanda.
        $atur('B11', ': '.($a->jenis_kelamin === 'L' ? '■' : '□').' Laki Laki');
        $atur('C11', ($a->jenis_kelamin === 'P' ? '■' : '□').' Perempuan');
        $atur('B12', ': '.($a->tempat_lahir ?? '-'));
        $umur = $a->umurPada($this->acuan);
        $atur('B13', ': '.($a->tanggal_lahir?->format('d/m/Y') ?? '-').' / '.($umur !== null ? $umur.' ' : ''));
        $kawin = [
            'B14' => ': □ Menikah', 'C14' => '□ Lajang', 'D14' => '□ Janda', 'E14' => '□ Duda',
        ];
        $selKawin = match (true) {
            $a->status_perkawinan === 'Kawin' => 'B14',
            $a->status_perkawinan === 'Belum Kawin' => 'C14',
            in_array($a->status_perkawinan, ['Cerai Mati', 'Cerai Hidup'], true) => $a->jenis_kelamin === 'P' ? 'D14' : 'E14',
            default => null,
        };
        foreach ($kawin as $sel => $teks) {
            $atur($sel, $sel === $selKawin ? str_replace('□', '■', $teks) : $teks);
        }
        if ($a->status_dalam_keluarga === 'Kepala Keluarga') {
            $atur('B15', ': ■ Kepala Rumah Tangga');
            $atur('C15', '□ Anggota Keluarga');
        } else {
            $atur('B15', ': □ Kepala Rumah Tangga');
            $atur('C15', '■ Anggota Keluarga, status: '.($a->status_dalam_keluarga ?? '-'));
        }
        $agamaSel = [
            'Islam' => 'B16', 'Kristen' => 'C16', 'Katolik' => 'D16', 'Hindu' => 'E16',
            'Buddha' => 'B17', 'Khonghucu' => 'C17',
        ];
        foreach ($agamaSel as $namaAgama => $sel) {
            $teksAsli = (string) $ws->getCell($sel)->getValue();
            $atur($sel, str_replace('□', $a->agama === $namaAgama ? '■' : '□', $teksAsli === '' ? '□ '.$namaAgama : $teksAsli));
        }
        // Pilihan "Kepercayaan lain" pada templat berada di sel B18.
        if ($a->agama === 'Lainnya') {
            $teksAsli = (string) $ws->getCell('B18')->getValue();
            if ($teksAsli !== '') {
                $atur('B18', str_replace('□', '■', $teksAsli));
            }
        }
        $atur('B19', ': '.($a->alamat ?? $keluarga->alamat ?? '-'));
        $atur('B20', 'Desa/Kel '.$this->pengaturan('nama_desa', '').' Kec. '.$this->pengaturan('kecamatan', ''));
        $atur('B21', 'Kab/Kota '.$this->pengaturan('kabupaten', '').' Prov. '.$this->pengaturan('provinsi', ''));
        $pendidikanSel = [
            'Tidak Sekolah' => 'B22', 'Buta Huruf' => 'B22', 'Tidak Tamat SD' => 'B22', 'Belum Sekolah' => 'B22',
            'SD' => 'C22', 'SMP' => 'D22', 'SMA' => 'B23', 'Diploma' => 'B24',
            'Sarjana' => 'C24', 'Pascasarjana' => 'D24',
        ];
        foreach (['B22', 'C22', 'D22', 'B23', 'B24', 'C24', 'D24', 'E24'] as $sel) {
            $teksAsli = (string) $ws->getCell($sel)->getValue();
            if ($teksAsli !== '') {
                $atur($sel, str_replace('□', ($pendidikanSel[$a->pendidikan] ?? null) === $sel ? '■' : '□', $teksAsli));
            }
        }
        $pekerjaanSel = [
            'Petani' => 'B25', 'Pedagang' => 'C25', 'Swasta' => 'D25', 'Wirausaha' => 'E25',
            'PNS' => 'B26', 'TNI/Polri' => 'C26',
        ];
        foreach (['B25', 'C25', 'D25', 'E25', 'B26', 'C26'] as $sel) {
            $teksAsli = (string) $ws->getCell($sel)->getValue();
            if ($teksAsli !== '') {
                $atur($sel, str_replace('□', ($pekerjaanSel[$a->pekerjaan] ?? null) === $sel ? '■' : '□', $teksAsli));
            }
        }
        if ($a->pekerjaan && ! isset($pekerjaanSel[$a->pekerjaan])) {
            $atur('D26', '■ Lainnya: '.$a->pekerjaan);
        }
        $yaTidak = function (string $selYa, string $selTidak, ?bool $nilai, string $labelYa = 'Ya', string $labelTidak = 'Tidak') use ($atur) {
            $atur($selYa, ': '.($nilai === true ? '■' : '□').' '.$labelYa);
            $atur($selTidak, ($nilai === false ? '■' : '□').' '.$labelTidak);
        };
        $yaTidak('B27', 'C27', $a->akseptor_kb);
        if ($a->jenis_kb) {
            $ws->setCellValue('C27', $ws->getCell('C27')->getValue().' Jenis Akseptor KB: '.$a->jenis_kb);
        }
        $yaTidak('B28', 'C28', $a->ikut_posyandu);
        if ($a->frekuensi_posyandu) {
            $ws->setCellValue('C28', $ws->getCell('C28')->getValue().' Frekuensi '.$a->frekuensi_posyandu);
        }
        $yaTidak('B29', 'C29', $a->ikut_bkb);
        $yaTidak('B31', 'C31', $a->punya_tabungan);
        $yaTidak('B32', 'C32', $a->ikut_kelompok_belajar);
        if ($a->jenis_kelompok_belajar) {
            // Kotak Paket A/B/C/KF berada di B33 sampai E33; pilihan yang
            // cocok dicentang, dan jenis lain ditulis apa adanya.
            $paket = ['Paket A' => 'B33', 'Paket B' => 'C33', 'Paket C' => 'D33', 'KF' => 'E33'];
            $selPaket = null;
            foreach ($paket as $namaPaket => $sel) {
                if (stripos($a->jenis_kelompok_belajar, $namaPaket) !== false) {
                    $selPaket = $sel;
                    break;
                }
            }
            if ($selPaket !== null) {
                $atur($selPaket, str_replace('□', '■', (string) $ws->getCell($selPaket)->getValue()));
            } else {
                $atur('B33', ': Jenis: '.$a->jenis_kelompok_belajar);
            }
        }
        $yaTidak('B34', 'C34', $a->ikut_paud);
        $yaTidak('B35', 'C35', $a->ikut_koperasi);
        if ($a->jenis_koperasi) {
            $ws->setCellValue('C35', $ws->getCell('C35')->getValue().' Jenis Koperasi: '.$a->jenis_koperasi);
        }
    }

    private function isiKegiatanWarga(?Worksheet $ws, Anggota $a): void
    {
        if (! $ws) {
            return;
        }
        $baris = 5;
        foreach (Anggota::KEGIATAN as $namaKegiatan) {
            $keg = $a->kegiatan->firstWhere('kegiatan', $namaKegiatan);
            $ws->setCellValue('C'.$baris, $keg?->ikut ? 'Y' : 'T');
            if ($keg?->keterangan) {
                $ws->setCellValue('D'.$baris, $keg->keterangan);
            }
            $baris++;
        }
    }

    private function isiDataKeluarga(?Worksheet $ws, Keluarga $keluarga): void
    {
        if (! $ws) {
            return;
        }
        $r = $this->rekap->ringkasanKeluarga($keluarga);
        $ws->setCellValue('A6', 'Dasa Wisma '.$this->dasawisma->nama);
        $ws->setCellValue('A7', 'RT '.($this->rt?->nama ?? '').' RW '.($this->rw?->nama ?? ''));
        $ws->setCellValue('A8', 'Desa/Kel '.$this->pengaturan('nama_desa', ''));
        $ws->setCellValue('A9', 'Kab/Kota '.$this->pengaturan('kabupaten', ''));
        $ws->setCellValue('D11', $keluarga->nama_kepala);
        $ws->setCellValue('D12', $r['jumlah_anggota']);
        $ws->setCellValue('E13', $r['laki_laki']);
        $ws->setCellValue('E14', $r['perempuan']);
        $ws->setCellValue('D16', max(1, (int) ($keluarga->jumlah_kk ?: 1)));
        $ws->setCellValue('B18', $r['balita']);
        $ws->setCellValue('D18', $r['pus']);
        $ws->setCellValue('F18', $r['wus']);
        $ws->setCellValue('H18', $r['tiga_buta']);
        $ws->setCellValue('A19', 'e) Ibu Hamil '.$r['ibu_hamil'].' orang');
        $ws->setCellValue('D19', $r['ibu_menyusui']);
        $ws->setCellValue('F19', $r['lansia']);

        $baris = 24;
        foreach ($keluarga->anggota as $i => $a) {
            if ($baris > 30) {
                break;
            } // baris 31 pada templat berisi catatan kaki
            $ws->setCellValue('A'.$baris, $i + 1);
            $ws->setCellValue('B'.$baris, $a->no_registrasi);
            $ws->setCellValue('C'.$baris, $a->nama);
            $ws->setCellValue('D'.$baris, $a->status_dalam_keluarga);
            $ws->setCellValue('E'.$baris, $a->status_perkawinan);
            $ws->setCellValue($a->jenis_kelamin === 'L' ? 'F'.$baris : 'G'.$baris, $a->jenis_kelamin);
            $umur = $a->umurPada($this->acuan);
            $ws->setCellValue('H'.$baris, ($a->tanggal_lahir?->format('d-m-Y') ?? '').($umur !== null ? ' / '.$umur.' Th' : ''));
            $ws->setCellValue('I'.$baris, $a->pendidikan);
            $ws->setCellValue('J'.$baris, $a->pekerjaan);
            $baris++;
        }

        // Pilihan pada baris 33 sampai 40 ditandai dengan menebalkan huruf
        // pilihan yang sesuai, mengikuti cara kader melingkari pilihan di kertas.
        $tebal = fn (string $sel) => $ws->getStyle($sel)->getFont()->setBold(true);
        if ($keluarga->makanan_pokok === 'Beras') {
            $tebal('E33');
        } elseif ($keluarga->makanan_pokok) {
            $tebal('G33');
            $ws->setCellValue('G33', 'Non Beras Jenis: '.$keluarga->makanan_pokok);
        }
        if ($keluarga->punya_jamban !== null) {
            $tebal($keluarga->punya_jamban ? 'E34' : 'G34');
        }
        if ($keluarga->jumlah_jamban !== null) {
            $ws->setCellValue('J34', $keluarga->jumlah_jamban);
        }
        match (true) {
            $keluarga->sumber_air === 'PDAM' => $tebal('E35'),
            in_array($keluarga->sumber_air, ['Sumur Bor', 'Sumur Gali', 'Sumur'], true) => $tebal('G35'),
            $keluarga->sumber_air === 'Sungai' => $tebal('I35'),
            $keluarga->sumber_air !== null => $tebal('K35'),
            default => null,
        };
        if ($keluarga->tempat_sampah !== null) {
            $tebal($keluarga->tempat_sampah ? 'E36' : 'G36');
        }
        if ($keluarga->saluran_air_limbah !== null) {
            $tebal($keluarga->saluran_air_limbah ? 'E37' : 'G37');
        }
        if ($keluarga->kriteria_rumah === 'Sehat') {
            $tebal('E38');
        }
        if ($keluarga->kriteria_rumah === 'Kurang Sehat') {
            $tebal('G38');
        }
        if ($keluarga->ikut_up2k !== null) {
            $tebal($keluarga->ikut_up2k ? 'E39' : 'G39');
        }
        if ($keluarga->ikut_up2k && $keluarga->jenis_usaha_up2k) {
            $ws->setCellValue('E39', 'Ya (jenis usaha: '.$keluarga->jenis_usaha_up2k.')');
        }
        if ($keluarga->usaha_kesehatan_lingkungan !== null) {
            $tebal($keluarga->usaha_kesehatan_lingkungan ? 'E40' : 'G40');
        }
    }

    private function isiBarisSederhana(?Worksheet $ws, $baris): void
    {
        if (! $ws) {
            return;
        }
        $r = 7;
        foreach ($baris as $i => $item) {
            if ($r > 16) {
                break;
            }
            $ws->setCellValue('A'.$r, $i + 1);
            $ws->setCellValue('B'.$r, $item->kategori);
            $ws->setCellValue('C'.$r, $item->komoditi);
            $ws->setCellValue('D'.$r, $item->jumlah);
            $r++;
        }
    }

    private function isiCatatanKeluarga(?Worksheet $ws, Keluarga $keluarga): void
    {
        if (! $ws) {
            return;
        }
        $ws->setCellValue('D7', ': '.$keluarga->nama_kepala);
        $ws->setCellValue('D8', ': '.$this->dasawisma->nama);
        $ws->setCellValue('D9', ': '.$this->acuan->year);
        if ($keluarga->kriteria_rumah) {
            $ws->setCellValue('N7', ': '.($keluarga->kriteria_rumah === 'Sehat' ? 'Layak huni' : 'Tidak layak huni'));
        }
        if ($keluarga->punya_jamban !== null) {
            $ws->setCellValue('N8', ': '.($keluarga->punya_jamban ? 'Ada' : 'Tidak'));
        }
        if ($keluarga->jumlah_jamban !== null) {
            $ws->setCellValue('P8', $keluarga->jumlah_jamban);
        }
        if ($keluarga->sumber_air) {
            $label = match (true) {
                $keluarga->sumber_air === 'PDAM' => 'PDAM',
                in_array($keluarga->sumber_air, ['Sumur Bor', 'Sumur Gali', 'Sumur'], true) => 'Sumur',
                default => 'Lainnya: '.$keluarga->sumber_air,
            };
            $ws->setCellValue('N9', ': '.$label);
        }
        if ($keluarga->tempat_sampah !== null) {
            $ws->setCellValue('N10', ': '.($keluarga->tempat_sampah ? 'Ada' : 'Tidak'));
        }

        // Kolom kegiatan K sampai R dipetakan menurut label kolomnya:
        // K Penghayatan dan Pengamalan Pancasila, L Gotong Royong (kegiatan
        // Kerjabakti pada sheet kegiatan warga), M Pendidikan dan
        // Keterampilan (kelompok belajar), N Pengembangan Kehidupan
        // Berkoperasi (koperasi), Q Kesehatan (Posyandu). Kegiatan lain yang
        // diikuti ditulis namanya pada kolom S Keterangan.
        $tanpaKolom = ['Rukun Kematian', 'Kegiatan Keagamaan', 'Jimpitan', 'Arisan', 'Lain Lain'];
        $baris = 15;
        foreach ($keluarga->anggota as $a) {
            if ($baris > 42) {
                break;
            } // templat berhenti pada baris 42
            $ws->setCellValue('A'.$baris, $baris - 14);
            $ws->setCellValue('B'.$baris, $a->nama);
            $ws->setCellValue('C'.$baris, $a->status_perkawinan);
            $ws->setCellValue('D'.$baris, $a->jenis_kelamin);
            $ws->setCellValue('E'.$baris, $a->tempat_lahir);
            $umur = $a->umurPada($this->acuan);
            $ws->setCellValue('F'.$baris, ($a->tanggal_lahir?->format('d-m-Y') ?? '').($umur !== null ? ' / '.$umur.' Th' : ''));
            $ws->setCellValue('G'.$baris, $a->agama);
            $ws->setCellValue('H'.$baris, $a->pendidikan);
            $ws->setCellValue('I'.$baris, $a->pekerjaan);
            if ($a->berkebutuhan_khusus) {
                $ws->setCellValue('J'.$baris, 'V');
            }
            $ikut = fn (string $nama) => $a->kegiatan->firstWhere('kegiatan', $nama)?->ikut;
            if ($ikut('Penghayatan dan Pengamalan Pancasila')) {
                $ws->setCellValue('K'.$baris, 'V');
            }
            if ($ikut('Kerjabakti')) {
                $ws->setCellValue('L'.$baris, 'V');
            }
            if ($a->ikut_kelompok_belajar) {
                $ws->setCellValue('M'.$baris, 'V');
            }
            if ($a->ikut_koperasi) {
                $ws->setCellValue('N'.$baris, 'V');
            }
            if ($a->ikut_pangan) {
                $ws->setCellValue('O'.$baris, 'V');
            }
            if ($a->ikut_sandang) {
                $ws->setCellValue('P'.$baris, 'V');
            }
            if ($a->ikut_posyandu) {
                $ws->setCellValue('Q'.$baris, 'V');
            }
            if ($a->ikut_perencanaan_sehat) {
                $ws->setCellValue('R'.$baris, 'V');
            }
            $ket = collect($tanpaKolom)->filter(fn ($n) => $ikut($n))->implode(', ');
            if ($ket !== '') {
                $ws->setCellValue('S'.$baris, $ket);
            }
            $baris++;
        }
    }

    /* ================= Rekap data dan kegiatan warga ================= */

    /** Menurunkan nilai kolom-kolom rekap dari satu ringkasan RekapService. */
    private function nilaiUnit(array $r): array
    {
        $pdam = $r['per_sumber_air']['PDAM'] ?? 0;
        $sumur = ($r['per_sumber_air']['Sumur Bor'] ?? 0) + ($r['per_sumber_air']['Sumur Gali'] ?? 0) + ($r['per_sumber_air']['Sumur'] ?? 0);
        $sungai = $r['per_sumber_air']['Sungai'] ?? 0;
        $dll = array_sum($r['per_sumber_air']) - $pdam - $sumur - $sungai;
        $beras = $r['per_makanan_pokok']['Beras'] ?? 0;

        return [
            'kk' => $r['jumlah_kk'],
            'tot_l' => $r['laki_laki'], 'tot_p' => $r['perempuan'],
            'bal_l' => $r['balita_laki_laki'], 'bal_p' => $r['balita_perempuan'],
            'pus' => $r['pus'], 'wus' => $r['wus'],
            'hamil' => $r['ibu_hamil'], 'menyusui' => $r['ibu_menyusui'],
            'lansia' => $r['lansia'],
            'buta' => $r['tiga_buta'], 'buta_l' => $r['tiga_buta_laki_laki'], 'buta_p' => $r['tiga_buta_perempuan'],
            'kebutuhan' => $r['berkebutuhan_khusus'],
            'sehat' => $r['per_kriteria_rumah']['Sehat'] ?? 0,
            'tidak_sehat' => array_sum($r['per_kriteria_rumah']) - ($r['per_kriteria_rumah']['Sehat'] ?? 0),
            'sampah' => $r['kk_tempat_sampah'], 'spal' => $r['kk_saluran_air_limbah'],
            'mck' => $r['kk_punya_jamban'],
            'pdam' => $pdam, 'sumur' => $sumur, 'sungai' => $sungai, 'dll' => $dll,
            'beras' => $beras, 'non_beras' => array_sum($r['per_makanan_pokok']) - $beras,
            'up2k' => $r['kk_ikut_up2k'], 'pekarangan' => $r['kk_hatinya'],
            'industri' => $r['kk_industri'], 'kesling' => $r['kk_usaha_kesehatan_lingkungan'],
        ];
    }

    private function cariBarisJumlah(Worksheet $ws, int $dariBaris): ?int
    {
        for ($r = $dariBaris; $r <= $ws->getHighestRow(); $r++) {
            foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $kol) {
                if (strtoupper(trim((string) $ws->getCell($kol.$r)->getValue())) === 'JUMLAH') {
                    return $r;
                }
            }
        }

        return null;
    }

    private function petaAnak(): array
    {
        if ($this->petaAnak === null) {
            $this->petaAnak = Wilayah::query()
                ->orderBy('nama')
                ->get()
                ->groupBy('induk_id')
                ->all();
        }

        return $this->petaAnak;
    }

    /** Anak langsung dari peta yang sudah dimuat. */
    private function anakDari(Wilayah $w)
    {
        return $this->petaAnak()[$w->id] ?? collect();
    }

    private function pengaturan(string $kunci, ?string $bawaan = null): ?string
    {
        if (! array_key_exists($kunci, $this->cachePengaturan)) {
            $this->cachePengaturan[$kunci] = Pengaturan::ambil($kunci, $bawaan);
        }

        return $this->cachePengaturan[$kunci] ?? $bawaan;
    }

    private function wilayahAkar(): Wilayah
    {
        return $this->desa ?? $this->dusun ?? $this->rw ?? $this->rt ?? $this->dasawisma;
    }

    /**
     * Memuat seluruh keluarga satu kali, lalu menghitung ringkasan per
     * Dasawisma. Rekap tiap jenjang di atasnya cukup menjumlahkan angka
     * Dasawisma, sehingga tidak ada pengambilan data berulang per jenjang.
     */
    private function muatAgregat(): void
    {
        if ($this->ringkasanDasawisma !== null) {
            return;
        }

        $this->ringkasanDasawisma = [];
        $this->bumilDasawisma = [];

        $ids = $this->idDasawismaLokal($this->wilayahAkar());
        foreach ($ids as $id) {
            $this->ringkasanDasawisma[$id] = $this->rekap->ringkasanKosong();
            $this->bumilDasawisma[$id] = $this->rekap->statistikBumilKosong();
        }

        $keluarga = Keluarga::with(['anggota.kegiatan', 'peristiwa', 'hatinyaPkk', 'industriRumahTangga'])
            ->whereIn('dasawisma_id', $ids)
            ->where('status_data', 'TERDATA')
            ->orderBy('id')
            ->get();

        foreach ($keluarga as $k) {
            $id = $k->dasawisma_id;
            $this->ringkasanDasawisma[$id] = $this->tambahAngka(
                $this->ringkasanDasawisma[$id] ?? [],
                $this->rekap->ringkasanKeluarga($k),
            );
            $this->bumilDasawisma[$id] = $this->tambahAngka(
                $this->bumilDasawisma[$id] ?? [],
                $this->rekap->statistikBumilKeluarga($k),
            );
        }
    }

    /** Menjumlahkan dua kerangka rekap, termasuk sub-array seperti per_kegiatan. */
    private function tambahAngka(array $a, array $b): array
    {
        foreach ($b as $kunci => $nilai) {
            if (is_array($nilai)) {
                $a[$kunci] = $this->tambahAngka(is_array($a[$kunci] ?? null) ? $a[$kunci] : [], $nilai);
            } else {
                $a[$kunci] = ($a[$kunci] ?? 0) + $nilai;
            }
        }

        return $a;
    }

    private function ringkasanWilayah(Wilayah $w): array
    {
        if (isset($this->cacheRingkasan[$w->id])) {
            return $this->cacheRingkasan[$w->id];
        }

        $this->muatAgregat();
        $hasil = $this->rekap->ringkasanKosong();
        foreach ($this->idDasawismaLokal($w) as $id) {
            $hasil = $this->tambahAngka($hasil, $this->ringkasanDasawisma[$id] ?? []);
        }

        return $this->cacheRingkasan[$w->id] = $hasil;
    }

    private function statistikBumilWilayah(Wilayah $w): array
    {
        if (isset($this->cacheBumil[$w->id])) {
            return $this->cacheBumil[$w->id];
        }

        $this->muatAgregat();
        $hasil = $this->rekap->statistikBumilKosong();
        foreach ($this->idDasawismaLokal($w) as $id) {
            $hasil = $this->tambahAngka($hasil, $this->bumilDasawisma[$id] ?? []);
        }

        return $this->cacheBumil[$w->id] = $hasil;
    }

    /** Seluruh keturunan dari peta yang sudah dimuat, tanpa query tambahan. */
    private function keturunanLokal(Wilayah $w, bool $termasukDiri = true): array
    {
        $hasil = $termasukDiri ? [$w] : [];
        foreach ($this->petaAnak()[$w->id] ?? [] as $anak) {
            $hasil = array_merge($hasil, $this->keturunanLokal($anak, true));
        }

        return $hasil;
    }

    private function jumlahTurunan(Wilayah $w, string $tingkat): int
    {
        $kunci = $w->id.'|'.$tingkat;
        if (! array_key_exists($kunci, $this->cacheTurunan)) {
            $this->cacheTurunan[$kunci] = collect($this->keturunanLokal($w, false))
                ->where('tingkat', $tingkat)
                ->count();
        }

        return $this->cacheTurunan[$kunci];
    }

    /** @return array<int> */
    private function idDasawismaLokal(Wilayah $w): array
    {
        if ($w->tingkat === 'DASAWISMA') {
            return [$w->id];
        }

        return collect($this->keturunanLokal($w))
            ->where('tingkat', 'DASAWISMA')
            ->pluck('id')
            ->all();
    }

    /**
     * Menulis baris-baris unit dan baris JUMLAH pada satu sheet rekap.
     * $petaKolom memetakan kunci nilaiUnit (atau kunci hitungan wilayah)
     * ke huruf kolom pada sheet itu.
     */
    private function tulisBarisRekap(Worksheet $ws, array $daftarUnit, array $petaKolom, int $barisMulai, ?int $barisJumlah, array $total): void
    {
        $batas = $barisJumlah !== null ? $barisJumlah - 1 : $barisMulai + 24;
        $baris = $barisMulai;
        foreach ($daftarUnit as $unit) {
            if ($baris > $batas) {
                break;
            }
            $ws->setCellValue('A'.$baris, $baris - $barisMulai + 1);
            $ws->setCellValue('B'.$baris, $unit['nama']);
            foreach ($petaKolom as $kunci => $kolom) {
                $ws->setCellValue($kolom.$baris, $unit['nilai'][$kunci] ?? 0);
            }
            $baris++;
        }
        if ($barisJumlah !== null) {
            foreach ($petaKolom as $kunci => $kolom) {
                $ws->setCellValue($kolom.$barisJumlah, $total[$kunci] ?? 0);
            }
        }
    }

    private function isiRekapData(Spreadsheet $wb): void
    {
        $tahun = $this->acuan->year;

        // --- Sheet 13: Dasawisma, barisnya satu per keluarga ---
        $ws = $wb->getSheetByName('rekap cat data &keg.warga');
        if ($ws) {
            $ws->setCellValue('X6', $this->dasawisma->nama);
            $ws->setCellValue('X7', ($this->rt?->nama ?? '').' / '.($this->rw?->nama ?? ''));
            $ws->setCellValue('X8', $this->pengaturan('nama_desa', ''));
            $ws->setCellValue('X9', $tahun);
            $peta = [
                'kk' => 'C', 'tot_l' => 'D', 'tot_p' => 'E', 'bal_l' => 'F', 'bal_p' => 'G',
                'pus' => 'H', 'wus' => 'I', 'hamil' => 'J', 'menyusui' => 'K', 'lansia' => 'L',
                'buta' => 'M', 'kebutuhan' => 'N', 'sehat' => 'O', 'tidak_sehat' => 'P', 'sampah' => 'Q', 'spal' => 'R',
                'mck' => 'S', 'pdam' => 'T', 'sumur' => 'U', 'dll' => 'V', 'beras' => 'W',
                'non_beras' => 'X', 'up2k' => 'Y', 'pekarangan' => 'Z', 'industri' => 'AA', 'kesling' => 'AB',
            ];
            $keluarga = Keluarga::where('dasawisma_id', $this->dasawisma->id)
                ->where('status_data', 'TERDATA')->orderBy('nama_kepala')->get();
            $unit = $keluarga->map(fn (Keluarga $k) => [
                'nama' => $k->nama_kepala,
                'nilai' => $this->nilaiUnit($this->rekap->ringkasanKeluarga($k)),
            ])->all();
            $total = $this->nilaiUnit($this->ringkasanWilayah($this->dasawisma));
            $this->tulisBarisRekap($ws, $unit, $peta, 15, $this->cariBarisJumlah($ws, 15), $total);
        }

        // --- Sheet 15: RT, barisnya satu per Dasawisma ---
        $ws = $wb->getSheetByName('rekap cat data &keg.warga rt');
        if ($ws && $this->rt) {
            $ws->setCellValue('Y6', $this->dasawisma->nama);
            $ws->setCellValue('Y7', ($this->rt->nama ?? '').' / '.($this->rw?->nama ?? ''));
            $ws->setCellValue('Y8', $this->pengaturan('nama_desa', ''));
            $ws->setCellValue('Y9', $tahun);
            $peta = [
                'jml_krt' => 'C', 'kk' => 'D', 'tot_l' => 'E', 'tot_p' => 'F', 'bal_l' => 'G', 'bal_p' => 'H',
                'pus' => 'I', 'wus' => 'J', 'hamil' => 'K', 'menyusui' => 'L', 'lansia' => 'M',
                'buta' => 'N', 'kebutuhan' => 'O', 'sehat' => 'P', 'tidak_sehat' => 'Q', 'sampah' => 'R', 'spal' => 'S',
                'mck' => 'T', 'pdam' => 'U', 'sumur' => 'V', 'dll' => 'W', 'beras' => 'X',
                'non_beras' => 'Y', 'up2k' => 'Z', 'pekarangan' => 'AA', 'industri' => 'AB', 'kesling' => 'AC',
            ];
            $unit = collect($this->anakDari($this->rt))->map(function (Wilayah $dUnit) {
                $r = $this->ringkasanWilayah($dUnit);

                return ['nama' => $dUnit->nama, 'nilai' => array_merge($this->nilaiUnit($r), [
                    'jml_krt' => $r['jumlah_krt'],
                ])];
            })->all();
            $rTotal = $this->ringkasanWilayah($this->rt);
            $total = array_merge($this->nilaiUnit($rTotal), ['jml_krt' => $rTotal['jumlah_krt']]);
            $this->tulisBarisRekap($ws, $unit, $peta, 15, $this->cariBarisJumlah($ws, 15), $total);
        }

        // --- Sheet 17: RW, barisnya satu per RT ---
        $ws = $wb->getSheetByName('rekap cat data &keg.warga rw');
        if ($ws && $this->rw) {
            $ws->setCellValue('AA6', $this->dasawisma->nama);
            $ws->setCellValue('AA7', ($this->rt?->nama ?? '').' / '.($this->rw->nama ?? ''));
            $ws->setCellValue('AA8', $this->pengaturan('nama_desa', ''));
            $ws->setCellValue('AA9', $tahun);
            $peta = [
                'jml_dasawisma' => 'C', 'jml_krt' => 'D', 'kk' => 'E', 'tot_l' => 'F', 'tot_p' => 'G',
                'bal_l' => 'H', 'bal_p' => 'I', 'pus' => 'J', 'wus' => 'K', 'hamil' => 'L',
                'menyusui' => 'M', 'lansia' => 'N', 'buta_l' => 'O', 'buta_p' => 'P', 'kebutuhan' => 'Q',
                'sehat' => 'R', 'tidak_sehat' => 'S', 'sampah' => 'T', 'spal' => 'U', 'mck' => 'V',
                'pdam' => 'W', 'sumur' => 'X', 'dll' => 'Y', 'beras' => 'Z', 'non_beras' => 'AA',
                'up2k' => 'AB', 'pekarangan' => 'AC', 'industri' => 'AD', 'kesling' => 'AE',
            ];
            $unit = collect($this->anakDari($this->rw))->map(function (Wilayah $rtUnit) {
                $r = $this->ringkasanWilayah($rtUnit);

                return ['nama' => $rtUnit->nama, 'nilai' => array_merge($this->nilaiUnit($r), [
                    'jml_dasawisma' => $this->jumlahTurunan($rtUnit, 'DASAWISMA'),
                    'jml_krt' => $r['jumlah_krt'],
                ])];
            })->all();
            $rTotal = $this->ringkasanWilayah($this->rw);
            $total = array_merge($this->nilaiUnit($rTotal), [
                'jml_dasawisma' => $this->jumlahTurunan($this->rw, 'DASAWISMA'),
                'jml_krt' => $rTotal['jumlah_krt'],
            ]);
            $this->tulisBarisRekap($ws, $unit, $peta, 15, $this->cariBarisJumlah($ws, 15), $total);
        }

        // --- Sheet 19: Dusun, barisnya satu per RW ---
        $ws = $wb->getSheetByName('rekap cat data &keg.warga dsn');
        if ($ws && $this->dusun) {
            $ws->setCellValue('AB6', $this->dasawisma->nama);
            $ws->setCellValue('AB7', ($this->rt?->nama ?? '').' / '.($this->rw?->nama ?? ''));
            $ws->setCellValue('AB8', $this->pengaturan('nama_desa', ''));
            $ws->setCellValue('AB9', $tahun);
            $peta = [
                'jml_rt' => 'C', 'jml_dasawisma' => 'D', 'jml_krt' => 'E', 'kk' => 'F',
                'tot_l' => 'G', 'tot_p' => 'H', 'bal_l' => 'I', 'bal_p' => 'J', 'pus' => 'K',
                'wus' => 'L', 'hamil' => 'M', 'menyusui' => 'N', 'lansia' => 'O',
                'buta_l' => 'P', 'buta_p' => 'Q', 'kebutuhan' => 'R', 'sehat' => 'S', 'tidak_sehat' => 'T',
                'sampah' => 'U', 'spal' => 'V', 'mck' => 'W', 'pdam' => 'X', 'sumur' => 'Y',
                'dll' => 'Z', 'beras' => 'AA', 'non_beras' => 'AB', 'up2k' => 'AC',
                'pekarangan' => 'AD', 'industri' => 'AE', 'kesling' => 'AF',
            ];
            $unit = collect($this->anakDari($this->dusun))->map(function (Wilayah $rwUnit) {
                $r = $this->ringkasanWilayah($rwUnit);

                return ['nama' => $rwUnit->nama, 'nilai' => array_merge($this->nilaiUnit($r), [
                    'jml_rt' => $this->jumlahTurunan($rwUnit, 'RT'),
                    'jml_dasawisma' => $this->jumlahTurunan($rwUnit, 'DASAWISMA'),
                    'jml_krt' => $r['jumlah_krt'],
                ])];
            })->all();
            $rTotal = $this->ringkasanWilayah($this->dusun);
            $total = array_merge($this->nilaiUnit($rTotal), [
                'jml_rt' => $this->jumlahTurunan($this->dusun, 'RT'),
                'jml_dasawisma' => $this->jumlahTurunan($this->dusun, 'DASAWISMA'),
                'jml_krt' => $rTotal['jumlah_krt'],
            ]);
            $this->tulisBarisRekap($ws, $unit, $peta, 15, $this->cariBarisJumlah($ws, 15), $total);
        }

        // --- Sheet 20: Desa, barisnya satu per Dusun ---
        $ws = $wb->getSheetByName('rekap cat data &keg.warga desa');
        if ($ws && $this->desa) {
            $ws->setCellValue('D5', $this->pengaturan('nama_desa', ''));
            $ws->setCellValue('D6', $this->pengaturan('kecamatan', ''));
            $ws->setCellValue('D7', $this->pengaturan('kabupaten', ''));
            $ws->setCellValue('D8', $this->pengaturan('provinsi', ''));
            $peta = [
                'jml_rw' => 'C', 'jml_rt' => 'D', 'jml_dasawisma' => 'E', 'jml_krt' => 'F', 'kk' => 'G',
                'tot_l' => 'H', 'tot_p' => 'I', 'bal_l' => 'J', 'bal_p' => 'K', 'pus' => 'L',
                'wus' => 'M', 'hamil' => 'N', 'menyusui' => 'O', 'lansia' => 'P', 'buta' => 'Q',
                'sehat' => 'R', 'tidak_sehat' => 'S', 'sampah' => 'T', 'spal' => 'U',
                'pdam' => 'V', 'sumur' => 'W', 'sungai' => 'X', 'dll' => 'Y', 'mck' => 'Z',
                'beras' => 'AA', 'non_beras' => 'AB', 'up2k' => 'AC', 'pekarangan' => 'AD',
                'industri' => 'AE', 'kesling' => 'AF',
            ];
            $unit = collect($this->anakDari($this->desa))->map(function (Wilayah $dusunUnit) {
                $r = $this->ringkasanWilayah($dusunUnit);

                return ['nama' => $dusunUnit->nama, 'nilai' => array_merge($this->nilaiUnit($r), [
                    'jml_rw' => $this->jumlahTurunan($dusunUnit, 'RW'),
                    'jml_rt' => $this->jumlahTurunan($dusunUnit, 'RT'),
                    'jml_dasawisma' => $this->jumlahTurunan($dusunUnit, 'DASAWISMA'),
                    'jml_krt' => $r['jumlah_krt'],
                ])];
            })->all();
            $rTotal = $this->ringkasanWilayah($this->desa);
            $total = array_merge($this->nilaiUnit($rTotal), [
                'jml_rw' => $this->jumlahTurunan($this->desa, 'RW'),
                'jml_rt' => $this->jumlahTurunan($this->desa, 'RT'),
                'jml_dasawisma' => $this->jumlahTurunan($this->desa, 'DASAWISMA'),
                'jml_krt' => $rTotal['jumlah_krt'],
            ]);
            $this->tulisBarisRekap($ws, $unit, $peta, 15, $this->cariBarisJumlah($ws, 15), $total);
        }
    }

    /* ================= Rekap bumil ================= */

    private function petaBumilDasawisma(Worksheet $ws): void
    {
        $ws->setCellValue('F9', $this->dasawisma->nama);
        $ws->setCellValue('F10', $this->rt?->nama ?? '');
        $ws->setCellValue('F11', $this->rw?->nama ?? '');
        $ws->setCellValue('F12', $this->dusun?->nama ?? '');
        $ws->setCellValue('F13', $this->pengaturan('nama_desa', ''));
        $ws->setCellValue('B15', ': '.self::NAMA_BULAN[$this->acuan->month]);
        $ws->setCellValue('B16', ': '.$this->acuan->year);

        // Rekap bumil adalah laporan bulanan: rincian peristiwa yang terjadi
        // pada bulan lain tidak ikut ditulis, agar baris dan angka JUMLAH
        // pada lembar yang sama tidak saling bertentangan.
        $barisBumil = array_values(array_filter(
            $this->rekap->barisBumil([$this->dasawisma->id]),
            function (array $b): bool {
                if ($b['status'] === 'Hamil') {
                    return true;
                }
                $tanggal = $b['tanggal_lahir'] ?? $b['tanggal_meninggal'];

                return $tanggal !== null && $tanggal->isSameMonth($this->acuan);
            },
        ));
        $baris = 23;
        $jml = ['F' => 0, 'G' => 0, 'I' => 0, 'J' => 0, 'M' => 0, 'N' => 0];
        foreach ($barisBumil as $b) {
            if ($baris > 29) {
                break;
            } // baris 30 adalah JUMLAH pada templat
            $ws->setCellValue('A'.$baris, $baris - 22);
            $ws->setCellValue('B'.$baris, $b['nama_ibu']);
            $ws->setCellValue('C'.$baris, $b['nama_suami']);
            $ws->setCellValue('D'.$baris, $b['status'] === 'Kematian' ? 'Meninggal' : $b['status']);
            if ($b['nama_bayi']) {
                $ws->setCellValue('E'.$baris, $b['nama_bayi']);
                if ($b['jenis_kelamin_bayi'] === 'L') {
                    $ws->setCellValue('F'.$baris, 'V');
                    $jml['F']++;
                }
                if ($b['jenis_kelamin_bayi'] === 'P') {
                    $ws->setCellValue('G'.$baris, 'V');
                    $jml['G']++;
                }
                if ($b['tanggal_lahir']) {
                    $ws->setCellValue('H'.$baris, $b['tanggal_lahir']->format('d-m-Y'));
                }
                if ($b['akte_kelahiran'] === true) {
                    $ws->setCellValue('I'.$baris, 'V');
                    $jml['I']++;
                }
                if ($b['akte_kelahiran'] === false) {
                    $ws->setCellValue('J'.$baris, 'V');
                    $jml['J']++;
                }
            }
            if ($b['nama_meninggal']) {
                $ws->setCellValue('K'.$baris, $b['nama_meninggal']);
                $ws->setCellValue('L'.$baris, $b['status_meninggal']);
                if ($b['jenis_kelamin_meninggal'] === 'L') {
                    $ws->setCellValue('M'.$baris, 'V');
                    $jml['M']++;
                }
                if ($b['jenis_kelamin_meninggal'] === 'P') {
                    $ws->setCellValue('N'.$baris, 'V');
                    $jml['N']++;
                }
                if ($b['tanggal_meninggal']) {
                    $ws->setCellValue('O'.$baris, $b['tanggal_meninggal']->format('d-m-Y'));
                }
                $ws->setCellValue('P'.$baris, $b['sebab_meninggal']);
            }
            if ($b['keterangan']) {
                $ws->setCellValue('Q'.$baris, $b['keterangan']);
            }
            $baris++;
        }
        foreach ($jml as $kol => $nilai) {
            $ws->setCellValue($kol.'30', $nilai);
        }
        $s = $this->statistikBumilWilayah($this->dasawisma);
        $ws->setCellValue('C33', ': '.$s['hamil']);
        $ws->setCellValue('C34', ': '.$s['melahirkan']);
        $ws->setCellValue('C35', ': '.$s['nifas']);
        $ws->setCellValue('C36', ': '.$s['ibu_meninggal']);
        $ws->setCellValue('C37', ': '.($s['bayi_lahir_laki_laki'] + $s['bayi_lahir_perempuan']));
        $ws->setCellValue('C38', ': '.($s['bayi_meninggal_laki_laki'] + $s['bayi_meninggal_perempuan']));
        $ws->setCellValue('C39', ': '.$s['ibu_meninggal']);
    }

    private function tulisBarisBumilAgregat(Worksheet $ws, array $daftarUnit, array $petaKolom, int $barisMulai, int $barisJumlah, array $total): void
    {
        $baris = $barisMulai;
        foreach ($daftarUnit as $unit) {
            if ($baris >= $barisJumlah) {
                break;
            }
            $ws->setCellValue('A'.$baris, $baris - $barisMulai + 1);
            $ws->setCellValue('B'.$baris, $unit['nama']);
            foreach ($petaKolom as $kunci => $kolom) {
                $ws->setCellValue($kolom.$baris, $unit['nilai'][$kunci] ?? 0);
            }
            $baris++;
        }
        foreach ($petaKolom as $kunci => $kolom) {
            $ws->setCellValue($kolom.$barisJumlah, $total[$kunci] ?? 0);
        }
    }

    private function nilaiBumil(Wilayah $w): array
    {
        $s = $this->statistikBumilWilayah($w);

        return array_merge($s, [
            'jml_rt' => $this->jumlahTurunan($w, 'RT'),
            'jml_rw' => $this->jumlahTurunan($w, 'RW'),
            'jml_dasawisma' => $this->jumlahTurunan($w, 'DASAWISMA'),
        ]);
    }

    private function isiRekapBumil(Spreadsheet $wb): void
    {
        $bulan = self::NAMA_BULAN[$this->acuan->month];
        $tahun = $this->acuan->year;

        $ws = $wb->getSheetByName('rekap bumil');
        if ($ws) {
            $this->petaBumilDasawisma($ws);
        }

        // --- Sheet 24: RT, barisnya satu per Dasawisma ---
        $ws = $wb->getSheetByName('rekap bumil rt');
        if ($ws && $this->rt) {
            $ws->setCellValue('C9', 'RT '.($this->rt->nama ?? '').' / RW '.($this->rw?->nama ?? '').' / Dusun '.($this->dusun?->nama ?? ''));
            $ws->setCellValue('C10', $this->pengaturan('nama_desa', ''));
            $ws->setCellValue('C11', $this->pengaturan('kecamatan', ''));
            $ws->setCellValue('C12', $this->pengaturan('kabupaten', ''));
            $ws->setCellValue('C13', $this->pengaturan('provinsi', ''));
            $ws->setCellValue('N8', $bulan);
            $ws->setCellValue('N9', $tahun);
            $peta = [
                'hamil' => 'C', 'melahirkan' => 'D', 'nifas' => 'E', 'ibu_meninggal' => 'F',
                'bayi_lahir_laki_laki' => 'G', 'bayi_lahir_perempuan' => 'H',
                'akte_ada' => 'I', 'akte_tidak_ada' => 'J',
                'bayi_meninggal_laki_laki' => 'K', 'bayi_meninggal_perempuan' => 'L',
                'balita_meninggal_laki_laki' => 'M', 'balita_meninggal_perempuan' => 'N',
            ];
            $unit = collect($this->anakDari($this->rt))->map(fn (Wilayah $d) => ['nama' => $d->nama, 'nilai' => $this->nilaiBumil($d)])->all();
            $this->tulisBarisBumilAgregat($ws, $unit, $peta, 23, 30, $this->nilaiBumil($this->rt));
        }

        // --- Sheet 26: RW, barisnya satu per RT ---
        $ws = $wb->getSheetByName('rekap bumil rw');
        if ($ws && $this->rw) {
            $ws->setCellValue('D9', $this->pengaturan('provinsi', ''));
            $peta = [
                'jml_dasawisma' => 'C', 'hamil' => 'D', 'melahirkan' => 'E', 'nifas' => 'F',
                'ibu_meninggal' => 'G', 'bayi_lahir_laki_laki' => 'H', 'bayi_lahir_perempuan' => 'I',
                'akte_ada' => 'J', 'akte_tidak_ada' => 'K',
                'bayi_meninggal_laki_laki' => 'L', 'bayi_meninggal_perempuan' => 'M',
                'balita_meninggal_laki_laki' => 'N', 'balita_meninggal_perempuan' => 'O',
            ];
            $unit = collect($this->anakDari($this->rw))->map(fn (Wilayah $rtUnit) => ['nama' => $rtUnit->nama, 'nilai' => $this->nilaiBumil($rtUnit)])->all();
            $this->tulisBarisBumilAgregat($ws, $unit, $peta, 15, 22, $this->nilaiBumil($this->rw));
        }

        // --- Sheet 28: Dusun, barisnya satu per RW ---
        $ws = $wb->getSheetByName('rekap bumil dsn');
        if ($ws && $this->dusun) {
            $peta = [
                'jml_rt' => 'C', 'jml_dasawisma' => 'D', 'hamil' => 'E', 'melahirkan' => 'F',
                'nifas' => 'G', 'ibu_meninggal' => 'H',
                'bayi_lahir_laki_laki' => 'I', 'bayi_lahir_perempuan' => 'J',
                'akte_ada' => 'K', 'akte_tidak_ada' => 'L',
                'bayi_meninggal_laki_laki' => 'M', 'bayi_meninggal_perempuan' => 'N',
                'balita_meninggal_laki_laki' => 'O', 'balita_meninggal_perempuan' => 'P',
            ];
            $unit = collect($this->anakDari($this->dusun))->map(fn (Wilayah $rwUnit) => ['nama' => $rwUnit->nama, 'nilai' => $this->nilaiBumil($rwUnit)])->all();
            $this->tulisBarisBumilAgregat($ws, $unit, $peta, 15, 22, $this->nilaiBumil($this->dusun));
        }

        // --- Sheet 30: Desa, barisnya satu per Dusun ---
        $ws = $wb->getSheetByName('rekap bumil desakelurahan');
        if ($ws && $this->desa) {
            $ws->setCellValue('E10', $this->pengaturan('nama_desa', ''));
            $ws->setCellValue('E11', $this->pengaturan('kecamatan', ''));
            $ws->setCellValue('E12', $this->pengaturan('kabupaten', ''));
            $ws->setCellValue('E13', $this->pengaturan('provinsi', ''));
            $ws->setCellValue('Q8', $bulan);
            $ws->setCellValue('Q9', $tahun);
            $peta = [
                'jml_rw' => 'C', 'jml_rt' => 'D', 'jml_dasawisma' => 'E', 'hamil' => 'F',
                'melahirkan' => 'G', 'nifas' => 'H', 'ibu_meninggal' => 'I',
                'bayi_lahir_laki_laki' => 'J', 'bayi_lahir_perempuan' => 'K',
                'akte_ada' => 'L', 'akte_tidak_ada' => 'M',
                'bayi_meninggal_laki_laki' => 'N', 'bayi_meninggal_perempuan' => 'O',
                'balita_meninggal_laki_laki' => 'P', 'balita_meninggal_perempuan' => 'Q',
            ];
            $unit = collect($this->anakDari($this->desa))->map(fn (Wilayah $dusunUnit) => ['nama' => $dusunUnit->nama, 'nilai' => $this->nilaiBumil($dusunUnit)])->all();
            $this->tulisBarisBumilAgregat($ws, $unit, $peta, 20, 27, $this->nilaiBumil($this->desa));
        }
    }
}
