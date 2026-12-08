<?php

namespace App\Console\Commands;

use App\Services\CadanganDataService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Membuat cadangan data ke folder cadangan.
 *
 * Berkas memakai format yang sama dengan unduhan di halaman Cadangan,
 * sehingga dapat dipulihkan lewat aplikasi maupun phpMyAdmin. Tidak perlu
 * biner mysqldump: isi tabel ditulis langsung dari koneksi aplikasi.
 */
class CadangkanDasawisma extends Command
{
    protected $signature = 'dasawisma:cadangan
        {--keep=14 : Jumlah hari berkas cadangan disimpan}
        {--path= : Folder tujuan cadangan}';

    protected $description = 'Membuat cadangan data Pendataan Dasawisma';

    public function handle(CadanganDataService $layanan): int
    {
        $folder = (string) ($this->option('path') ?: $layanan->folder());

        try {
            $berkas = $layanan->simpanKe($folder);
        } catch (\Throwable $e) {
            $this->error('Cadangan gagal dibuat: '.$e->getMessage());

            return self::FAILURE;
        }

        $ukuran = File::size($berkas);

        if ($ukuran < 1) {
            File::delete($berkas);
            $this->error('Berkas cadangan kosong. Periksa izin folder cadangan.');

            return self::FAILURE;
        }

        $this->bersihkanCadanganLama($folder, (int) $this->option('keep'));

        $this->info('Cadangan dibuat: '.$berkas);
        $this->line('Ukuran: '.number_format($ukuran / 1024, 1, ',', '.').' KB');

        return self::SUCCESS;
    }

    /** Menghapus cadangan yang lebih tua dari jumlah hari yang diminta. */
    private function bersihkanCadanganLama(string $folder, int $hari): void
    {
        if ($hari <= 0) {
            return;
        }

        $batas = now()->subDays($hari)->getTimestamp();
        $pola = rtrim($folder, '/\\').DIRECTORY_SEPARATOR.'dasa-cadangan-*.sql';

        foreach (File::glob($pola) ?: [] as $berkas) {
            if (File::lastModified($berkas) < $batas) {
                File::delete($berkas);
            }
        }
    }
}
