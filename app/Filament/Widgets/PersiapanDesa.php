<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\PengaturanDasawisma;
use App\Filament\Resources\Penggunas\PenggunaResource;
use App\Filament\Resources\Wilayahs\WilayahResource;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\User;
use App\Models\Wilayah;
use Filament\Widgets\Widget;

/**
 * Empat langkah yang harus selesai sebelum desa dapat memakai aplikasi.
 *
 * Checklist hanya tampil untuk Admin Desa dan menghitung keadaan sebenarnya
 * dari basis data, bukan dari centang yang disimpan terpisah. Karena itu
 * langkah yang sudah selesai tidak dapat "lupa" tercentang.
 */
class PersiapanDesa extends Widget
{
    protected string $view = 'filament.widgets.persiapan-desa';

    protected int | string | array $columnSpan = ['default' => 'full'];

    protected static ?int $sort = 0;

    protected static ?bool $isLazyLoaded = false;

    /** Keadaan sesaat setelah tombol sembunyikan ditekan. */
    public bool $disembunyikan = false;

    public static function canView(): bool
    {
        return (bool) auth()->user()?->adalahAdmin()
            && Pengaturan::ambil('persiapan_disembunyikan') !== '1';
    }

    public function sembunyikan(): void
    {
        Pengaturan::simpan('persiapan_disembunyikan', '1');

        $this->disembunyikan = true;
    }

    protected function getViewData(): array
    {
        $langkah = [
            [
                'judul' => 'Isi identitas desa',
                'teks' => 'Nama desa dan kecamatan dipakai di halaman resmi serta workbook.',
                'selesai' => filled(Pengaturan::ambil('nama_desa')) && filled(Pengaturan::ambil('kecamatan')),
                'url' => PengaturanDasawisma::getUrl() . '#identitas',
            ],
            [
                'judul' => 'Susun wilayah',
                'teks' => 'Dari Desa, Dusun, RW, RT, sampai kelompok Dasawisma.',
                'selesai' => Wilayah::query()->where('tingkat', 'DASAWISMA')->exists(),
                'url' => WilayahResource::getUrl('index'),
            ],
            [
                'judul' => 'Buat akun petugas',
                'teks' => 'Pengurus PKK dan Kader Dasawisma masuk dengan akun masing-masing.',
                'selesai' => User::query()->where('peran', '!=', 'ADMIN')->exists(),
                'url' => PenggunaResource::getUrl('create'),
            ],
            [
                'judul' => 'Buat periode',
                'teks' => 'Tentukan rentang pendataan, lalu kunci setelah laporan disahkan.',
                'selesai' => Periode::query()->exists(),
                'url' => PengaturanDasawisma::getUrl() . '#periode',
            ],
        ];

        return [
            'langkah' => $langkah,
            'selesai' => count(array_filter(array_column($langkah, 'selesai'))),
            'jumlah' => count($langkah),
        ];
    }
}
