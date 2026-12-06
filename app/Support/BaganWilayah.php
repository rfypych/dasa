<?php

namespace App\Support;

use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Support\Collection;

/**
 * Menyiapkan data bagan wilayah dalam satu kali query.
 *
 * Satu query memuat seluruh wilayah yang boleh dilihat beserta jumlah
 * keluarga di setiap Dasawisma. Ringkasan (jumlah RW, RT, Dasawisma, dan KK)
 * dihitung di PHP dengan rekursi, jadi tidak ada query tambahan per baris.
 */
class BaganWilayah
{
    /**
     * @return array{
     *     akar: Collection<int, Wilayah>,
     *     perInduk: Collection<int, Collection<int, Wilayah>>,
     *     ringkas: array<int, array{kk: int, tingkat: array<string, int>}>,
     *     jumlah: int,
     *     label: array<string, string>,
     *     urutanRingkas: array<int, string>,
     *     bolehSusun: bool
     * }
     */
    public static function data(?User $pengguna = null): array
    {
        $pengguna ??= auth()->user();
        $idTerlihat = $pengguna?->idWilayahTerlihat();

        $semua = Wilayah::query()
            ->withCount('keluarga')
            ->when($idTerlihat !== null, fn ($query) => $query->whereIn('id', $idTerlihat))
            ->orderBy('nama')
            ->get();

        /** @var Collection<int, Collection<int, Wilayah>> $perInduk */
        $perInduk = $semua->groupBy(fn (Wilayah $wilayah): int => (int) ($wilayah->induk_id ?? 0));

        $idAda = $semua->pluck('id')->map(fn (int|string $id): int => (int) $id)->all();

        // Untuk Pengurus PKK, akar bagan adalah wilayah tanggung jawabnya.
        // Induk di atasnya tidak ikut dimuat sehingga tidak tampil.
        $akar = $semua
            ->filter(fn (Wilayah $wilayah): bool => ! $wilayah->induk_id || ! in_array((int) $wilayah->induk_id, $idAda, true))
            ->values();

        $ringkas = [];

        foreach ($semua as $wilayah) {
            $ringkas[$wilayah->id] = self::ringkas($wilayah, $perInduk);
        }

        return [
            'akar' => $akar,
            'perInduk' => $perInduk,
            'ringkas' => $ringkas,
            'jumlah' => $semua->count(),
            'label' => [
                'DESA' => 'Desa',
                'DUSUN' => 'Dusun',
                'RW' => 'RW',
                'RT' => 'RT',
                'DASAWISMA' => 'Dasawisma',
            ],
            'urutanRingkas' => ['DUSUN', 'RW', 'RT', 'DASAWISMA'],
            'bolehSusun' => (bool) $pengguna?->adalahAdmin(),
        ];
    }

    /**
     * Jumlah keturunan per jenjang dan seluruh keluarga di bawah satu wilayah.
     *
     * @param  Collection<int, Collection<int, Wilayah>>  $perInduk
     * @return array{kk: int, tingkat: array<string, int>}
     */
    private static function ringkas(Wilayah $wilayah, Collection $perInduk): array
    {
        $hasil = [
            'kk' => $wilayah->tingkat === 'DASAWISMA' ? (int) $wilayah->keluarga_count : 0,
            'tingkat' => [],
        ];

        foreach ($perInduk->get($wilayah->id, collect()) as $anak) {
            $anakRingkas = self::ringkas($anak, $perInduk);

            $hasil['kk'] += $anakRingkas['kk'];
            $hasil['tingkat'][$anak->tingkat] = ($hasil['tingkat'][$anak->tingkat] ?? 0) + 1;

            foreach ($anakRingkas['tingkat'] as $tingkat => $jumlah) {
                $hasil['tingkat'][$tingkat] = ($hasil['tingkat'][$tingkat] ?? 0) + $jumlah;
            }
        }

        return $hasil;
    }
}
