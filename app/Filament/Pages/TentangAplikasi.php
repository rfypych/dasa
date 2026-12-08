<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Halaman informasi resmi mengenai aplikasi DASA, sekolah, pembimbing,
 * serta pengembang pada kegiatan Tugas Bakti Masyarakat.
 */
class TentangAplikasi extends Page
{
    protected static string | \BackedEnum | null $navigationIcon = Heroicon::OutlinedInformationCircle;

    protected static ?string $navigationLabel = 'Tentang Aplikasi';

    protected static ?string $title = 'Tentang Aplikasi';

    protected static ?string $slug = 'tentang';

    protected string $view = 'filament.pages.tentang-aplikasi';

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function canView(): bool
    {
        return static::canAccess();
    }

    public function getSubheading(): ?string
    {
        return 'Informasi aplikasi, tim pengembang, dan kegiatan Bakti Masyarakat SMK PGRI 1 Ngawi.';
    }

    /** @return array<string, string> */
    public function getInfoProyek(): array
    {
        return [
            'aplikasi' => 'DASA',
            'program' => 'Tugas Bakti Masyarakat',
            'tahun' => '2026/2027',
            'sekolah' => 'SMK PGRI 1 Ngawi',
            'desa_mitra' => 'Desa Grudo',
            'guru_pembimbing' => 'Slamet Yulianto',
            'pendamping' => 'Slamet Rizky',
            'pengembang' => 'Rofikul Huda',
            'email' => '0xrphy@gmail.com',
            'github' => 'rfypych',
            'github_url' => 'https://github.com/rfypych',
        ];
    }
}
