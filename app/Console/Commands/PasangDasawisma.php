<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Menyiapkan akun Admin Desa pertama pada basis data produksi.
 *
 * Seeder demo tidak dipakai di produksi. Perintah ini membuat satu akun admin
 * dengan kata sandi yang dimasukkan operator, sehingga tidak ada kata sandi
 * bawaan yang diketahui umum.
 */
class PasangDasawisma extends Command
{
    protected $signature = 'dasawisma:pasang
        {--name=Admin Desa : Nama lengkap admin}
        {--username=admin : Nama pengguna admin}
        {--password= : Kata sandi admin (kosongkan agar ditanyakan)}
        {--desa=Grudo : Nama desa bila belum ada}
        {--force : Perbarui akun admin yang sudah ada}';

    protected $description = 'Membuat akun Admin Desa pertama untuk pemakaian produksi';

    public function handle(): int
    {
        if (! Schema::hasTable('users') || ! Schema::hasTable('wilayah')) {
            $this->error('Basis data belum dimigrasi. Jalankan php artisan migrate --force terlebih dahulu.');

            return self::FAILURE;
        }

        $username = trim((string) $this->option('username'));

        if (! preg_match('/^[A-Za-z0-9._-]+$/', $username)) {
            $this->error('Nama pengguna hanya boleh berisi huruf, angka, titik, tanda hubung, dan garis bawah.');

            return self::FAILURE;
        }

        $nama = trim((string) $this->option('name')) ?: 'Admin Desa';
        $admin = User::where('username', $username)->first();

        if ($admin && ! $this->option('force')) {
            $this->error("Akun {$username} sudah ada. Gunakan --force bila ingin mengganti kata sandinya.");

            return self::FAILURE;
        }

        $sandi = (string) ($this->option('password') ?: env('DASAWISMA_ADMIN_PASSWORD', ''));

        if ($sandi === '') {
            if (! $this->input->isInteractive()) {
                $this->error('Kata sandi wajib diisi lewat --password atau variabel DASAWISMA_ADMIN_PASSWORD.');

                return self::FAILURE;
            }

            $sandi = (string) $this->secret('Kata sandi admin (minimal 8 karakter, huruf dan angka)');
            $ulang = (string) $this->secret('Ulangi kata sandi admin');

            if ($sandi !== $ulang) {
                $this->error('Kata sandi dan ulangannya tidak sama.');

                return self::FAILURE;
            }
        }

        $valid = Validator::make(
            ['password' => $sandi],
            ['password' => ['required', 'string', Password::min(8)->letters()->numbers()]],
        );

        if ($valid->fails()) {
            $this->error($valid->errors()->first('password'));

            return self::FAILURE;
        }

        $desaBaru = false;

        DB::transaction(function () use ($nama, $username, $sandi, &$desaBaru): void {
            $desa = Wilayah::query()->where('tingkat', 'DESA')->orderBy('id')->first();

            if (! $desa) {
                Wilayah::create([
                    'induk_id' => null,
                    'tingkat' => 'DESA',
                    'nama' => trim((string) $this->option('desa')) ?: 'Grudo',
                ]);
                $desaBaru = true;
            }

            User::updateOrCreate(
                ['username' => $username],
                [
                    'name' => $nama,
                    'email' => null,
                    'password' => $sandi,
                    'peran' => 'ADMIN',
                    'dasawisma_id' => null,
                    'wilayah_id' => null,
                ],
            );
        });

        $this->info("Akun Admin Desa {$username} siap dipakai.");
        if ($desaBaru) {
            $this->line('Kerangka Desa juga sudah dibuat. Lengkapi dusun, RW, RT, dan Dasawisma lewat menu Wilayah.');
        }
        $this->line('Langkah berikutnya: masuk ke /admin, ubah identitas desa, lalu buat akun kader dan pengurus.');

        return self::SUCCESS;
    }
}
