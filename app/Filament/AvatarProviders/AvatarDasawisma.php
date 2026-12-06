<?php

namespace App\Filament\AvatarProviders;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Avatar inisial yang dibuat di dalam aplikasi. Panel tidak boleh memuat
 * gambar dari layanan luar karena aplikasi dipakai tanpa internet.
 */
class AvatarDasawisma implements AvatarProvider
{
    public function get(Model $record): string
    {
        $inisial = str(Filament::getNameForDefaultAvatar($record))
            ->trim()
            ->explode(' ')
            ->map(function (string $bagian): string {
                $huruf = preg_replace('/^[^\p{L}\p{N}]+/u', '', $bagian);

                return filled($huruf) ? mb_substr($huruf, 0, 1) : '';
            })
            ->filter()
            ->take(2)
            ->join(' ');

        $inisial = htmlspecialchars($inisial, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40" role="img">
                <rect width="40" height="40" rx="20" fill="#155dfc"/>
                <text x="20" y="26" text-anchor="middle" font-family="Inter, ui-sans-serif, system-ui, sans-serif" font-size="15" font-weight="600" fill="#ffffff">{$inisial}</text>
            </svg>
            SVG;

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
