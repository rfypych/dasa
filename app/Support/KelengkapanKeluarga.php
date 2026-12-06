<?php

namespace App\Support;

/**
 * Menghitung berapa bagian formulir keluarga yang sudah berisi.
 *
 * Bagian A (keluarga), B (anggota), dan E (rumah) wajib bermakna. Bagian F
 * (pekarangan) dan H (peristiwa) memang boleh kosong bila belum ada, jadi
 * keduanya tetap dihitung sebagai bagian tetapi tidak menghalangi penyimpanan.
 */
class KelengkapanKeluarga
{
    public const BAGIAN = [
        'A' => 'Keluarga',
        'B' => 'Anggota',
        'E' => 'Rumah',
        'F' => 'Pekarangan',
        'H' => 'Peristiwa',
    ];

    /**
     * Huruf yang tercakup dalam satu langkah formulir. Langkah Anggota memuat
     * Bagian B dan C, sedangkan Pekarangan memuat Bagian F dan G, jadi butir
     * kelengkapan menyebut keduanya agar sama dengan judul langkah di formulir.
     *
     * @var array<string, string>
     */
    public const RINCIAN = [
        'A' => 'A',
        'B' => 'B dan C',
        'E' => 'E',
        'F' => 'F dan G',
        'H' => 'H',
    ];

    public const WAJIB = ['A', 'B', 'E'];

    /**
     * @return array{
     *     terisi: array<string, bool>,
     *     selesai: int,
     *     jumlah: int,
     *     wajib: array<int, string>,
     *     wajib_selesai: int,
     *     persen: int
     * }
     */
    public static function dari(array $data): array
    {
        $terisi = [
            'A' => filled($data['dasawisma_id'] ?? null) && filled($data['nama_kepala'] ?? null),
            'B' => collect($data['anggota'] ?? [])->contains(
                fn ($anggota): bool => filled($anggota['nama'] ?? null) && filled($anggota['tanggal_lahir'] ?? null)
            ),
            'E' => collect(['makanan_pokok', 'sumber_air', 'jenis_jamban', 'kriteria_rumah'])->contains(
                fn (string $kunci): bool => filled($data[$kunci] ?? null)
            ),
            'F' => collect($data['hatinya'] ?? [])->contains(fn ($baris): bool => filled($baris['komoditi'] ?? null))
                || collect($data['industri'] ?? [])->contains(fn ($baris): bool => filled($baris['komoditi'] ?? null)),
            'H' => collect($data['peristiwa'] ?? [])->contains(
                fn ($baris): bool => filled($baris['jenis'] ?? null) && filled($baris['tanggal'] ?? null)
            ),
        ];

        $selesai = count(array_filter($terisi));
        $jumlah = count(self::BAGIAN);
        $wajibSelesai = count(array_filter(array_intersect_key($terisi, array_flip(self::WAJIB))));

        return [
            'terisi' => $terisi,
            'selesai' => $selesai,
            'jumlah' => $jumlah,
            'wajib' => self::WAJIB,
            'wajib_selesai' => $wajibSelesai,
            'persen' => (int) round(($selesai / $jumlah) * 100),
        ];
    }
}
