<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Berkas cadangan ditolak sebelum atau selama pemulihan. Pesannya ditulis
 * untuk pengguna aplikasi, bukan untuk pengembang, karena ditampilkan apa
 * adanya pada notifikasi.
 */
final class CadanganTidakSahException extends RuntimeException
{
    public static function bukanCadangan(): self
    {
        return new self('Berkas ini bukan cadangan DASA. Pilih berkas .sql yang diunduh dari halaman Cadangan & pulihkan.');
    }

    public static function versiAsing(string $versi): self
    {
        return new self('Cadangan memakai format versi '.$versi.' yang tidak dikenal aplikasi ini. Unduh cadangan baru dari halaman ini.');
    }

    public static function mesinBeda(string $mesin, string $sekarang): self
    {
        return new self('Cadangan dibuat untuk basis data '.$mesin.', sedangkan aplikasi ini memakai '.$sekarang.'.');
    }

    public static function skemaBeda(): self
    {
        return new self('Cadangan dibuat pada versi aplikasi yang berbeda, jadi susunan tabelnya tidak cocok.');
    }

    public static function checksumSalah(): self
    {
        return new self('Isi berkas cadangan tidak cocok dengan sidik jarinya. Berkas mungkin rusak atau sudah diubah.');
    }

    public static function barisTidakSah(int $baris): self
    {
        return new self('Baris ke-'.$baris.' berisi pernyataan yang tidak diizinkan dalam cadangan DASA.');
    }

    public static function tidakLengkap(string $tabel): self
    {
        return new self('Cadangan tidak memuat isi tabel '.$tabel.', jadi tidak dapat dipulihkan secara utuh.');
    }

    public static function jumlahTidakCocok(string $tabel): self
    {
        return new self('Jumlah baris tabel '.$tabel.' tidak sesuai dengan isi berkas cadangan.');
    }
}
