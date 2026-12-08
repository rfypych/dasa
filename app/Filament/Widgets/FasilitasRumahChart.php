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

    protected int|string|array $columnSpan = ['default' => 'full'];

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
                    'backgroundColor' => [
                        '#9ae600',
                        '#2b7fff',
                        '#00d5be',
                        '#c27aff',
                        '#fb64b6',
                        '#fcc800',
                    ],
                    'hoverBackgroundColor' => [
                        '#7ccf00',
                        '#155dfc',
                        '#00bba7',
                        '#ad46ff',
                        '#f6339a',
                        '#f0b100',
                    ],
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 18,
                    'barPercentage' => 0.82,
                    'categoryPercentage' => 0.78,
                ],
            ],
            'labels' => array_keys($kategori),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'font' => ['family' => "'Inter Variable', 'Inter', sans-serif"],
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
                'tooltip' => [
                    'backgroundColor' => '#0a0a0a',
                    'titleColor' => '#ffffff',
                    'bodyColor' => '#ebebeb',
                    'padding' => 10,
                    'cornerRadius' => 10,
                    'titleFont' => ['size' => 13, 'weight' => '600', 'family' => "'Inter Variable', 'Inter', sans-serif"],
                    'bodyFont' => ['size' => 13, 'family' => "'Inter Variable', 'Inter', sans-serif"],
                ],
            ],
            'scales' => [
                'x' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'color' => 'rgba(10, 10, 10, 0.05)',
                        'drawTicks' => false,
                    ],
                    'border' => ['display' => false],
                    'ticks' => [
                        'precision' => 0,
                        'color' => '#a3a3a3',
                        'padding' => 8,
                        'maxTicksLimit' => 6,
                        'font' => ['size' => 12, 'family' => "'Inter Variable', 'Inter', sans-serif"],
                    ],
                ],
                'y' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'border' => ['display' => false],
                    'ticks' => [
                        // Enam batang harus selalu berlabel; Chart.js memangkas
                        // label kategori bila ruangnya sempit, dan batang tanpa
                        // label tidak bisa dibaca.
                        'autoSkip' => false,
                        'color' => '#737373',
                        'padding' => 8,
                        'font' => [
                            'size' => 13,
                            'weight' => '500',
                            'family' => "'Inter Variable', 'Inter', sans-serif",
                        ],
                    ],
                ],
            ],
        ];
    }
}
