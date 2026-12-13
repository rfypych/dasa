<?php

namespace App\Support;

/** Daftar pilihan tertutup untuk isian formulir, mengikuti istilah pada workbook dan cara pengisiannya. */
class Pilihan
{
    public static function statusPerkawinan(): array
    {
        return ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];
    }

    public static function statusDalamKeluarga(): array
    {
        return ['Kepala Keluarga', 'Suami', 'Istri', 'Anak', 'Menantu', 'Cucu', 'Orang Tua', 'Mertua', 'Famili Lain', 'Pembantu', 'Lainnya'];
    }

    public static function agama(): array
    {
        return ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu', 'Lainnya'];
    }

    public static function pendidikan(): array
    {
        return ['Belum Sekolah', 'Tidak Sekolah', 'Buta Huruf', 'SD', 'SMP', 'SMA', 'Diploma', 'Sarjana', 'Pascasarjana'];
    }

    public static function jabatanPkk(): array
    {
        return ['Ketua TP PKK', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Pokja I', 'Pokja II', 'Pokja III', 'Pokja IV', 'Kader Dasawisma', 'Bukan Pengurus'];
    }

    public static function jenisKb(): array
    {
        return ['Pil', 'Suntik', 'IUD', 'Implan', 'Kondom', 'MOW', 'MOP', 'Lainnya'];
    }

    public static function makananPokok(): array
    {
        return ['Beras', 'Jagung', 'Sagu', 'Ubi', 'Kentang', 'Lainnya'];
    }

    public static function jenisJamban(): array
    {
        return ['Leher Angsa dengan Septic Tank', 'Plengsengan', 'Cemplung', 'Lainnya'];
    }

    public static function sumberAir(): array
    {
        return ['PDAM', 'Sumur Bor', 'Sumur Gali', 'Mata Air', 'Sungai', 'Air Hujan', 'Lainnya'];
    }

    public static function kriteriaRumah(): array
    {
        return ['Sehat', 'Kurang Sehat'];
    }

    public static function kategoriHatinya(): array
    {
        return ['Tanaman Buah', 'Tanaman Sayur', 'Tanaman Obat Keluarga', 'Tanaman Hias', 'Ternak', 'Perikanan', 'Lainnya'];
    }

    public static function kategoriIndustri(): array
    {
        return ['Makanan', 'Minuman', 'Kerajinan', 'Pakaian', 'Jasa', 'Lainnya'];
    }

    public static function statusMeninggal(): array
    {
        return ['IBU' => 'Ibu', 'BAYI' => 'Bayi', 'BALITA' => 'Balita'];
    }

    /**
     * Tujuh kegiatan warga pada sheet Kegiatan Warga, dengan kunci pendek
     * yang aman dipakai sebagai nama medan formulir.
     *
     * @return array<string, string>
     */
    public static function kegiatan(): array
    {
        return [
            'penghayatan' => 'Penghayatan dan Pengamalan Pancasila',
            'kerjabakti' => 'Kerjabakti',
            'rukun_kematian' => 'Rukun Kematian',
            'keagamaan' => 'Kegiatan Keagamaan',
            'jimpitan' => 'Jimpitan',
            'arisan' => 'Arisan',
            'lain_lain' => 'Lain Lain',
        ];
    }

    /** Mengubah daftar nilai menjadi bentuk [nilai => nilai] untuk komponen Select. */
    public static function opsi(array $daftar): array
    {
        $hasil = [];
        foreach ($daftar as $kunci => $nilai) {
            $hasil[is_int($kunci) ? $nilai : $kunci] = $nilai;
        }

        return $hasil;
    }
}
