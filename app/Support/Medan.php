<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Penamaan medan formulir.
 *
 * Nama medan pada HTML memakai tanda kurung siku (anggota[0][nama]), sedangkan
 * kunci kesalahan validasi Laravel memakai titik (anggota.0.nama). Keduanya
 * harus menghasilkan id yang sama supaya pesan kesalahan dapat menaut tepat
 * ke isian yang bersangkutan.
 */
final class Medan
{
    /** Mengubah nama medan menjadi kunci kesalahan berbentuk titik. */
    public static function kunci(string $nama): string
    {
        return trim(str_replace(['[', ']'], ['.', ''], $nama), '.');
    }

    /** Id yang sama untuk nama medan maupun kunci kesalahan. */
    public static function id(string $nama): string
    {
        $bersih = preg_replace('/[^a-zA-Z0-9]+/', '-', self::kunci($nama)) ?? '';

        return 'medan-' . trim($bersih, '-');
    }

    /** Id turunan, dipakai untuk keterangan dan pesan kesalahan. */
    public static function idTurunan(string $nama, string $akhiran): string
    {
        return self::id($nama) . '-' . $akhiran;
    }
}
