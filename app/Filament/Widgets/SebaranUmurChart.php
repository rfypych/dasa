<?php

namespace App\Filament\Widgets;

use App\Models\Anggota;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

/**
 * Sebaran umur seluruh anggota keluarga yang sudah terdata, dipisah menurut
 * jenis kelamin. Angka mengikuti cakupan pengguna: kader hanya melihat
 * kelompok Dasawisma miliknya.
 */
class SebaranUmurChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'xl' => 2,
    ];

    protected ?string $heading = 'Sebaran umur anggota';

    protected ?string $description = 'Jumlah jiwa pada setiap kelompok umur, dipisah laki-laki dan perempuan.';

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
        $acuan = Carbon::now();
        $terlihat = auth()->user()?->idDasawismaTerlihat();

        $daftar = Anggota::query()
            ->whereHas('keluarga', function ($query) use ($terlihat): void {
                $query->where('status_data', 'TERDATA');

                if ($terlihat !== null) {
                    $query->whereIn('dasawisma_id', $terlihat);
                }
            })
            ->whereNotNull('tanggal_lahir')
            ->get(['tanggal_lahir', 'jenis_kelamin']);

        $label = [
            '0–4', '5–14', '15–24', '25–34',
            '35–44', '45–54', '55–64', '65+',
        ];

        $lakiLaki = array_fill_keys($label, 0);
        $perempuan = array_fill_keys($label, 0);

        foreach ($daftar as $anggota) {
            $umur = (int) $anggota->tanggal_lahir->diffInYears($acuan, false);

            if ($umur < 0) {
                continue;
            }

            $kunci = match (true) {
                $umur < 5 => '0–4',
                $umur < 15 => '5–14',
                $umur < 25 => '15–24',
                $umur < 35 => '25–34',
                $umur < 45 => '35–44',
                $umur < 55 => '45–54',
                $umur < 65 => '55–64',
                default => '65+',
            };

            $anggota->jenis_kelamin === 'L' ? $lakiLaki[$kunci]++ : $perempuan[$kunci]++;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Laki-laki',
                    'data' => array_values($lakiLaki),
                    'backgroundColor' => '#2b7fff',
                    'hoverBackgroundColor' => '#155dfc',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 28,
                    'barPercentage' => 0.84,
                    'categoryPercentage' => 0.72,
                ],
                [
                    'label' => 'Perempuan',
                    'data' => array_values($perempuan),
                    'backgroundColor' => '#00d5be',
                    'hoverBackgroundColor' => '#00bba7',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 28,
                    'barPercentage' => 0.84,
                    'categoryPercentage' => 0.72,
                ],
            ],
            'labels' => $label,
        ];
    }

    protected function getOptions(): array
    {
        return [
            // Huruf grafik mengikuti Inter Variable agar seragam dengan panel.
            'font' => ['family' => "'Inter Variable', 'Inter', sans-serif"],
            'layout' => ['padding' => ['top' => 8]],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'boxWidth' => 8,
                        'boxHeight' => 8,
                        'padding' => 18,
                        'color' => '#737373',
                        'font' => ['size' => 13, 'weight' => '500', 'family' => "'Inter Variable', 'Inter', sans-serif"],
                    ],
                ],
                'tooltip' => [
                    'backgroundColor' => '#0a0a0a',
                    'titleColor' => '#ffffff',
                    'bodyColor' => '#ebebeb',
                    'padding' => 10,
                    'cornerRadius' => 10,
                    'usePointStyle' => true,
                    'boxWidth' => 8,
                    'boxHeight' => 8,
                    'titleFont' => ['size' => 13, 'weight' => '600', 'family' => "'Inter Variable', 'Inter', sans-serif"],
                    'bodyFont' => ['size' => 13, 'family' => "'Inter Variable', 'Inter', sans-serif"],
                ],
            ],
            'scales' => [
                'x' => [
                    'stacked' => true,
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                    'ticks' => [
                        'color' => '#737373',
                        'padding' => 6,
                        'font' => ['size' => 12, 'family' => "'Inter Variable', 'Inter', sans-serif"],
                    ],
                ],
                'y' => [
                    'stacked' => true,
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
                        'maxTicksLimit' => 5,
                        'font' => ['size' => 12, 'family' => "'Inter Variable', 'Inter', sans-serif"],
                    ],
                ],
            ],
        ];
    }
}
