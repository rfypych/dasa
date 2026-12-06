<?php

namespace Database\Seeders;

use App\Models\Keluarga;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

/**
 * Data latihan untuk komputer lokal, bukan untuk produksi.
 *
 * Menjalankan DatabaseSeeder, membuat tiga akun demo, lalu mengisi data contoh.
 * Di server produksi jangan jalankan seeder ini; buat Admin Desa dengan
 * `php artisan dasawisma:pasang`.
 *
 * Pemakaian:
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $dasawisma = Wilayah::query()->where('tingkat', 'DASAWISMA')->orderBy('id')->first();
        $dusun = Wilayah::query()->where('tingkat', 'DUSUN')->where('nama', 'Ngronggi')->first();

        $akun = [
            ['name' => 'Admin Desa', 'username' => 'admin', 'password' => 'admin123', 'peran' => 'ADMIN', 'dasawisma_id' => null, 'wilayah_id' => null],
            ['name' => 'Pengurus PKK Ngronggi', 'username' => 'pengurus', 'password' => 'pengurus123', 'peran' => 'PENGURUS', 'dasawisma_id' => null, 'wilayah_id' => $dusun?->id],
            ['name' => 'Kader Pergiwati 1', 'username' => 'kader', 'password' => 'kader123', 'peran' => 'KADER', 'dasawisma_id' => $dasawisma?->id, 'wilayah_id' => null],
        ];

        foreach ($akun as $data) {
            User::updateOrCreate(
                ['username' => $data['username']],
                $data + ['email' => null],
            );
        }

        if (Keluarga::query()->exists()) {
            $this->command?->warn('Data keluarga sudah ada. Data contoh tidak diisi ulang agar tidak membuat duplikat.');

            return;
        }

        $this->call(DataContohSeeder::class);

        $this->command?->info('Akun demo: admin/admin123, pengurus/pengurus123, kader/kader123.');
        $this->command?->warn('Ganti atau hapus akun demo ini sebelum aplikasi dipakai di desa.');
    }
}
