<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * Membuat cadangan basis data ke storage/app/cadangan.
 *
 * Cadangan tidak disimpan di folder publik. Pada MySQL perintah memakai
 * mysqldump; bila biner tidak ditemukan, jalur dapat diisi lewat variabel
 * DASAWISMA_MYSQLDUMP_PATH. Pada SQLite berkas basis data disalin.
 */
class CadangkanDasawisma extends Command
{
    protected $signature = 'dasawisma:cadangan
        {--keep=14 : Jumlah hari berkas cadangan disimpan}
        {--path= : Folder tujuan cadangan}';

    protected $description = 'Membuat cadangan basis data Pendataan Dasawisma';

    public function handle(): int
    {
        $folder = (string) ($this->option('path') ?: storage_path('app/cadangan'));
        File::ensureDirectoryExists($folder);

        $waktu = now()->format('Y-m-d-His');
        $driver = DB::connection()->getDriverName();

        try {
            $berkas = match ($driver) {
                'mysql', 'mariadb' => $this->cadangkanMysql($folder, $waktu),
                'sqlite' => $this->cadangkanSqlite($folder, $waktu),
                default => null,
            };
        } catch (\Throwable $e) {
            $this->error('Cadangan gagal dibuat: ' . $e->getMessage());

            return self::FAILURE;
        }

        if (! $berkas) {
            $this->error('Jenis basis data "' . $driver . '" belum didukung oleh perintah ini.');

            return self::FAILURE;
        }

        $ukuran = File::size($berkas);

        if ($ukuran < 1) {
            File::delete($berkas);
            $this->error('Berkas cadangan kosong. Periksa izin folder dan biner mysqldump.');

            return self::FAILURE;
        }

        $this->bersihkanCadanganLama($folder, (int) $this->option('keep'));

        $this->info('Cadangan dibuat: ' . $berkas);
        $this->line('Ukuran: ' . number_format($ukuran / 1024, 1, ',', '.') . ' KB');

        return self::SUCCESS;
    }

    private function cadangkanMysql(string $folder, string $waktu): ?string
    {
        $biner = $this->cariMysqldump();

        if (! $biner) {
            throw new \RuntimeException(
                'mysqldump tidak ditemukan. Pasang klien MySQL atau isi DASAWISMA_MYSQLDUMP_PATH.'
            );
        }

        $koneksi = config('database.connections.mysql');
        $tujuan = $folder . DIRECTORY_SEPARATOR . 'dasawisma-' . $waktu . '.sql';

        $perintah = [
            $biner,
            '--host=' . ($koneksi['host'] ?? '127.0.0.1'),
            '--port=' . ($koneksi['port'] ?? '3306'),
            '--user=' . ($koneksi['username'] ?? 'root'),
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
            '--no-tablespaces',
            '--default-character-set=' . ($koneksi['charset'] ?? 'utf8mb4'),
            '--result-file=' . $tujuan,
            $koneksi['database'],
        ];

        $hasil = Process::env([
            'MYSQL_PWD' => (string) ($koneksi['password'] ?? ''),
        ])->timeout(3600)->run($perintah);

        if (! $hasil->successful()) {
            File::delete($tujuan);

            throw new \RuntimeException(trim($hasil->errorOutput()) ?: 'mysqldump keluar dengan kode ' . $hasil->exitCode());
        }

        return File::exists($tujuan) ? $tujuan : null;
    }

    private function cadangkanSqlite(string $folder, string $waktu): ?string
    {
        $sumber = config('database.connections.sqlite.database');

        if (! is_string($sumber) || ! File::exists($sumber)) {
            throw new \RuntimeException('Berkas basis data SQLite tidak ditemukan.');
        }

        $tujuan = $folder . DIRECTORY_SEPARATOR . 'dasawisma-' . $waktu . '.sqlite';
        File::copy($sumber, $tujuan);

        return $tujuan;
    }

    /** Mencari biner mysqldump dari variabel lingkungan, PATH, atau lokasi umum. */
    private function cariMysqldump(): ?string
    {
        $kandidat = [];

        if ($dariEnv = env('DASAWISMA_MYSQLDUMP_PATH')) {
            $kandidat[] = (string) $dariEnv;
        }

        $kandidat = array_merge($kandidat, [
            'C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin/mysqldump.exe',
            'C:/xampp/mysql/bin/mysqldump.exe',
            'C:/Program Files/MySQL/MySQL Server 8.0/bin/mysqldump.exe',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
        ]);

        foreach (glob('C:/laragon/bin/mysql/*/bin/mysqldump.exe') ?: [] as $laragon) {
            $kandidat[] = $laragon;
        }

        foreach ($kandidat as $jalur) {
            if (File::exists($jalur)) {
                return $jalur;
            }
        }

        $cari = PHP_OS_FAMILY === 'Windows' ? 'where mysqldump' : 'command -v mysqldump';
        $hasil = Process::timeout(10)->run($cari);

        if ($hasil->successful()) {
            $jalur = trim(strtok($hasil->output(), "\r\n") ?: '');

            if ($jalur !== '' && File::exists($jalur)) {
                return $jalur;
            }
        }

        return null;
    }

    private function bersihkanCadanganLama(string $folder, int $hari): void
    {
        if ($hari <= 0) {
            return;
        }

        $batas = now()->subDays($hari)->getTimestamp();

        foreach (File::files($folder) as $berkas) {
            if (! str_starts_with($berkas->getFilename(), 'dasawisma-')) {
                continue;
            }

            if ($berkas->getMTime() < $batas) {
                File::delete($berkas->getPathname());
            }
        }
    }
}
