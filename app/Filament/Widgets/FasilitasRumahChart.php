<?php

namespace App\Filament\Widgets;

use App\Models\Wilayah;
use App\Services\RekapService;
use Filament\Widgets\ChartWidget;

/**
 * Cakupan fasilitas rumah dan program PKK pada keluarga yang sudah terdata.
 * Satu batang mewakili satu hal yang dimiliki keluarga, sehingga kader bisa
 * melihat mana yang masih jarang, misalnya saluran air limbah atau UP2K.
 */
class FasilitasRumahChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = ['default' => 'full'];

    protected ?string $heading = 'Fasilitas dan program keluarga';

    protected ?string $description = 'Jumlah keluarga yang memiliki fasilitas atau mengikuti program, dari seluruh rumah tangga terdata.';

    protected ?string $maxHeight = '18rem';

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return auth()->check();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $query = Wilayah::query()->where('tingkat', 'DASAWISMA');
        $daftar = auth()->user()?->idDasawismaTerlihat();

        if ($daftar !== null) {
            $query->whereKey($daftar);
        }

        $angka = RekapService::untukTanggal()->ringkasanDasawisma($query->pluck('id')->all());

        $kategori = [
            'Jamban sendiri' => $angka['kk_punya_jamban'],
            'Tempat sampah' => $angka['kk_tempat_sampah'],
            'Saluran air limbah' => $angka['kk_saluran_air_limbah'],
            'Ikut UP2K' => $angka['kk_ikut_up2k'],
            'Hatinya PKK' => $angka['kk_hatinya'],
            'Industri rumah tangga' => $angka['kk_industri'],
        ];

        return [
            'datasets' => [
                [
                    'label' => 'Keluarga',
                    'data' => array_values($kategori),
                    'backgroundColor' => 'rgba(21, 93, 252, 0.85)',
                    'borderRadius' => 3,
                    'maxBarThickness' => 22,
                ],
            ],
            'labels' => array_keys($kategori),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
                'tooltip' => [
                    'titleFont' => ['size' => 14],
                    'bodyFont' => ['size' => 14],
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'color' => 'rgba(17, 24, 39, 0.06)',
                    ],
                    'ticks' => [
                        'precision' => 0,
                        'font' => ['size' => 14],
                    ],
                ],
                'y' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        // Enam batang harus selalu berlabel; Chart.js memangkas
                        // label kategori bila ruangnya sempit, dan batang tanpa
                        // label tidak bisa dibaca.
                        'autoSkip' => false,
                        'font' => ['size' => 14],
                    ],
                ],
            ],
        ];
    }
}
