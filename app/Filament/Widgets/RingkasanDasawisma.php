<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Models\Anggota;
use App\Models\Keluarga;
use App\Models\Wilayah;
use App\Services\RekapService;
use Carbon\Carbon;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;

/**
 * Enam kartu ringkasan dasbor. Setiap kartu memuat angka hari ini, satu baris
 * keterangan yang menjelaskan asal angka itu, dan garis kecil riwayat
 * pendataan dua belas bulan terakhir.
 *
 * Garis kecil itu bukan hiasan: nilainya dihitung dari tanggal catatan
 * keluarga dan anggota yang masuk, lalu dijumlah berjalan per bulan. Dengan
 * begitu kader melihat kapan data kelompoknya bertambah, bukan tren karangan.
 */
class RingkasanDasawisma extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected static ?bool $isLazyLoaded = false;

    protected int|array|null $columns = ['default' => 2, 'sm' => 2, 'lg' => 3, 'xl' => 3];

    protected int|string|array $columnSpan = ['default' => 'full'];

    public static function canView(): bool
    {
        return auth()->check();
    }

    protected function getStats(): array
    {
        $query = Wilayah::query()->where('tingkat', 'DASAWISMA');
        $daftar = auth()->user()?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereKey($daftar);
        }

        $acuan = now();
        $ids = $query->pluck('id')->all();

        $keluarga = Keluarga::with(['anggota', 'peristiwa'])
            ->whereIn('dasawisma_id', $ids)
            ->where('status_data', 'TERDATA')
            ->get();

        $anggota = $keluarga->flatMap->anggota;

        $umur = fn (Anggota $a): ?int => $a->umurPada($acuan);

        $balita = $anggota->filter(fn (Anggota $a): bool => ($u = $umur($a)) !== null && $u < 5);
        $wus = $anggota->filter(fn (Anggota $a): bool => $a->jenis_kelamin === 'P' && ($u = $umur($a)) !== null && $u >= 14 && $u <= 50);
        $lansia = $anggota->filter(fn (Anggota $a): bool => ($u = $umur($a)) !== null && $u >= 60);

        $angka = RekapService::untukTanggal($acuan)->ringkasanDasawisma($ids);

        /** URL daftar keluarga, disaring bila kartu menyebut satu kategori. */
        $daftarKeluarga = fn (?string $kategori = null): string => KeluargaResource::getUrl('index', $kategori
            ? ['filters' => ['kategori' => ['value' => $kategori]]]
            : []);

        return [
            Stat::make(
                $this->label('Keluarga terdata', 'Rumah tangga berstatus terdata di kelompok yang Anda lihat. Keluarga yang diarsipkan tidak dihitung.'),
                (string) $angka['jumlah_krt'],
            )
                ->description('Rumah tangga di kelompok ini')
                ->icon(Heroicon::OutlinedHome)
                ->color('primary')
                ->chartColor('primary')
                ->chart($this->deretBulanan($keluarga->pluck('created_at')))
                ->url($daftarKeluarga()),

            Stat::make(
                $this->label('Anggota keluarga', 'Seluruh anggota dari keluarga berstatus terdata. Satu keluarga dapat berisi beberapa anggota.'),
                (string) $angka['jumlah_anggota'],
            )
                ->description($angka['laki_laki'].' laki-laki, '.$angka['perempuan'].' perempuan')
                ->icon(Heroicon::OutlinedUsers)
                ->color('gray')
                ->chartColor('gray')
                ->chart($this->deretBulanan($anggota->pluck('created_at')))
                ->url($daftarKeluarga()),

            Stat::make(
                $this->label('Balita', 'Anggota berusia di bawah 5 tahun pada hari ini, dihitung dari tanggal lahir.'),
                (string) $angka['balita'],
            )
                ->description('Usia di bawah 5 tahun')
                ->icon(Heroicon::OutlinedFaceSmile)
                ->color('success')
                ->chartColor('success')
                ->chart($this->deretBulanan($balita->pluck('created_at')))
                ->url($daftarKeluarga('balita')),

            Stat::make(
                $this->label('Wanita usia subur', 'Perempuan berusia 14 sampai 50 tahun. Angka ini dipakai menghitung PUS dan peserta KB.'),
                (string) $angka['wus'],
            )
                ->description(
                    $this->label(
                        $angka['pus'].' pasangan usia subur',
                        'Pasangan suami-istri yang istrinya berusia 14 sampai 50 tahun.',
                    ),
                )
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('primary')
                ->chartColor('primary')
                ->chart($this->deretBulanan($wus->pluck('created_at')))
                ->url($daftarKeluarga('wus')),

            Stat::make(
                $this->label('Ibu hamil / menyusui', 'Keluarga dengan catatan kehamilan atau kelahiran. Dirinci lagi di halaman Rekap.'),
                $angka['ibu_hamil'].' / '.$angka['ibu_menyusui'],
            )
                ->description('Kehamilan dan kelahiran tercatat')
                ->icon(Heroicon::OutlinedHeart)
                ->color('warning')
                ->chartColor('warning')
                ->chart($this->deretBulanan(
                    $keluarga->flatMap->peristiwa
                        ->filter(fn ($p): bool => in_array($p->jenis, ['HAMIL', 'KELAHIRAN', 'MELAHIRKAN'], true))
                        ->pluck('tanggal')
                ))
                ->url($daftarKeluarga('hamil')),

            Stat::make(
                $this->label('Lanjut usia', 'Anggota berusia 60 tahun ke atas pada hari ini, dihitung dari tanggal lahir.'),
                (string) $angka['lansia'],
            )
                ->description('Usia 60 tahun ke atas')
                ->icon(Heroicon::OutlinedUser)
                ->color('info')
                ->chartColor('info')
                ->chart($this->deretBulanan($lansia->pluck('created_at')))
                ->url($daftarKeluarga('lansia')),
        ];
    }

    /**
     * Judul kartu dengan tanda tanya kecil yang menjelaskan asal angka.
     *
     * Tanda tanya memakai x-tooltip bawaan Filament, jadi dapat dibaca dengan
     * tetikus maupun fokus papan ketik tanpa JavaScript tambahan.
     */
    private function label(string $teks, string $bantuan): HtmlString
    {
        return new HtmlString(
            e($teks)
            .' <span class="kpi-tanya" tabindex="0" role="note" aria-label="'
            .e($bantuan)
            .'" x-tooltip="{ content: '
            .Js::from($bantuan)->toHtml()
            .', theme: $store.theme, allowHTML: false }">?</span>'
        );
    }

    /**
     * Jumlah berjalan per bulan selama dua belas bulan terakhir.
     *
     * @param  Collection<int, Carbon|null>  $tanggal
     * @return array<string, int>
     */
    private function deretBulanan(Collection $tanggal): array
    {
        $akhir = now()->startOfMonth();
        $awal = $akhir->copy()->subMonths(11);

        $perBulan = $tanggal
            ->filter()
            ->groupBy(fn (Carbon $t): string => $t->format('Y-m'))
            ->map(fn (Collection $baris): int => $baris->count());

        $deret = [];
        $jalan = 0;

        for ($i = 0; $i < 12; $i++) {
            $bulan = $awal->copy()->addMonths($i);
            $jalan += $perBulan->get($bulan->format('Y-m'), 0);
            $deret[$bulan->locale('id')->translatedFormat('M')] = $jalan;
        }

        return $deret;
    }
}
