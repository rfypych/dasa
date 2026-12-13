<?php

namespace App\Services;

use App\Models\Anggota;
use App\Models\Keluarga;
use App\Models\Peristiwa;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu-satunya tempat penurunan status kehamilan dan menyusui.
 *
 * Aturan ini dipakai bersama oleh formulir, halaman rincian keluarga, mesin
 * rekap, dan ekspor. Menyalin logika ini ke tempat lain DILARANG, karena
 * perbedaan kecil antar salinan pernah membuat angka rekap tidak cocok
 * dengan rincian keluarga pada aplikasi sebelumnya.
 *
 * Status diturunkan dari urutan peristiwa Bagian H milik seorang anggota
 * perempuan, diurutkan menurut tanggal kalender. Peristiwa penutup
 * (melahirkan, kehamilan berakhir, kematian) didahulukan sesudah peristiwa
 * pembuka (mulai hamil) bila terjadi pada hari yang sama.
 */
class StatusKehamilan
{
    private const PRIORITAS = [
        'HAMIL' => 1,
        'MELAHIRKAN' => 2,
        'KELAHIRAN' => 2,
        'KEHAMILAN_SELESAI' => 2,
        'KEMATIAN' => 2,
        'NIFAS_SELESAI' => 3,
        'MENYUSUI_SELESAI' => 3,
    ];

    /** Batas masa nifas dalam hari sesudah melahirkan. */
    private const BATAS_NIFAS_HARI = 40;

    /** Batas menyusui dalam bulan sesudah kelahiran bila tidak ada peristiwa berhenti menyusui. */
    private const BATAS_MENYUSUI_BULAN = 24;

    /**
     * @return array{status: ?string, menyusui: bool} status salah satu dari HAMIL, NIFAS, atau null
     */
    public static function untukAnggota(Anggota $anggota, Carbon $acuan): array
    {
        $peristiwa = Peristiwa::where('anggota_id', $anggota->id)
            ->where('tanggal', '<=', $acuan->toDateString())
            ->get();

        return static::turunkan($peristiwa, $acuan);
    }

    /**
     * Peta status untuk seluruh anggota perempuan dalam satu keluarga,
     * dihitung dari peristiwa keluarga itu dalam satu kali baca.
     *
     * @return array<int, array{status: ?string, menyusui: bool}>
     */
    public static function petaUntukKeluarga(Keluarga $keluarga, Carbon $acuan): array
    {
        $peristiwa = $keluarga->peristiwa
            ->filter(fn (Peristiwa $p) => $p->tanggal->lessThanOrEqualTo($acuan))
            ->groupBy('anggota_id');

        $peta = [];
        foreach ($keluarga->anggota->where('jenis_kelamin', 'P') as $anggota) {
            $peta[$anggota->id] = static::turunkan($peristiwa->get($anggota->id, collect()), $acuan);
        }

        return $peta;
    }

    /**
     * @param  Collection<int, Peristiwa>  $peristiwa
     * @return array{status: ?string, menyusui: bool}
     */
    private static function turunkan(Collection $peristiwa, Carbon $acuan): array
    {
        // Diurutkan dengan pembanding tunggal tanggal lalu prioritas, karena
        // sortBy berbentuk larik pada Laravel mengurutkan menurut kriteria
        // terakhir lebih dahulu dan pernah membalik urutan tanggal di sini.
        $terurut = $peristiwa
            ->sort(fn (Peristiwa $a, Peristiwa $b) => [$a->tanggal->timestamp, self::PRIORITAS[$a->jenis] ?? 9]
                <=> [$b->tanggal->timestamp, self::PRIORITAS[$b->jenis] ?? 9])
            ->values();

        $status = null;
        $menyusui = false;
        $tanggalLahir = null;

        foreach ($terurut as $p) {
            switch ($p->jenis) {
                case 'HAMIL':
                    $status = 'HAMIL';
                    break;
                case 'MELAHIRKAN':
                case 'KELAHIRAN':
                    $status = 'NIFAS';
                    $tanggalLahir = $p->tanggal->copy();
                    $menyusui = true;
                    break;
                case 'NIFAS_SELESAI':
                    if ($status === 'NIFAS') {
                        $status = null;
                    }
                    break;
                case 'MENYUSUI_SELESAI':
                    $menyusui = false;
                    break;
                case 'KEHAMILAN_SELESAI':
                    $status = null;
                    $menyusui = false;
                    $tanggalLahir = null;
                    break;
                case 'KEMATIAN':
                    // Kematian ibu yang bersangkutan menutup seluruh status.
                    $status = null;
                    $menyusui = false;
                    $tanggalLahir = null;
                    break;
            }
        }

        // Masa nifas berakhir dengan sendirinya sesudah batas hari, menyusui berlanjut.
        if ($status === 'NIFAS' && $tanggalLahir && $acuan->greaterThan($tanggalLahir->copy()->addDays(self::BATAS_NIFAS_HARI))) {
            $status = null;
        }
        // Menyusui berakhir dengan sendirinya sesudah batas bulan bila tidak dicatat berhenti.
        if ($menyusui && $tanggalLahir && $acuan->greaterThan($tanggalLahir->copy()->addMonths(self::BATAS_MENYUSUI_BULAN))) {
            $menyusui = false;
        }

        return ['status' => $status, 'menyusui' => $menyusui];
    }
}
