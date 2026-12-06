<?php

namespace App\Filament\Widgets;

use App\Models\Anggota;
use Filament\Widgets\ChartWidget;

/**
 * Perbandingan jumlah anggota laki-laki dan perempuan pada cakupan
 * pengguna. Kader hanya menghitung kelompok Dasawisma miliknya.
 */
class KomposisiAnggotaChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = [
        'default' => 'full',
        'xl' => 1,
    ];

    protected ?string $heading = 'Komposisi anggota';

    protected ?string $description = 'Jumlah anggota laki-laki dan perempuan pada data yang Anda layani.';

    protected ?string $maxHeight = '18rem';

    protected static ?bool $isLazyLoaded = false;

    public static function canView(): bool
    {
        return auth()->check();
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $daftar = auth()->user()?->idDasawismaTerlihat();

        $jumlah = Anggota::query()
            ->whereHas('keluarga', function ($query) use ($daftar): void {
                $query->where('status_data', 'TERDATA');

                if ($daftar !== null) {
                    $query->whereIn('dasawisma_id', $daftar);
                }
            })
            ->selectRaw('jenis_kelamin, count(*) as jumlah')
            ->groupBy('jenis_kelamin')
            ->get()
            ->pluck('jumlah', 'jenis_kelamin');

        return [
            'datasets' => [
                [
                    'label' => 'Jiwa',
                    'data' => [
                        (int) ($jumlah['L'] ?? 0),
                        (int) ($jumlah['P'] ?? 0),
                    ],
                    'backgroundColor' => ['#155dfc', '#9ca3af'],
                    'borderWidth' => 0,
                    'hoverOffset' => 4,
                ],
            ],
            'labels' => ['Laki-laki', 'Perempuan'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'boxWidth' => 8,
                        'boxHeight' => 8,
                        'padding' => 18,
                        'font' => ['size' => 14],
                    ],
                ],
                'tooltip' => [
                    'titleFont' => ['size' => 14],
                    'bodyFont' => ['size' => 14],
                ],
            ],
        ];
    }
}
