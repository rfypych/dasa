<?php

namespace Database\Seeders;

use App\Models\Pengaturan;
use App\Models\Wilayah;
use Illuminate\Database\Seeder;

/**
 * Kerangka awal yang aman untuk produksi: identitas desa dan nama dusun.
 *
 * Seeder ini tidak membuat akun dengan kata sandi bawaan. Setelah migrasi,
 * jalankan `php artisan dasawisma:pasang` untuk membuat Admin Desa pertama.
 * Data contoh untuk latihan ada di DataContohSeeder dan tidak dijalankan di sini.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $identitas = [
            'nama_desa' => 'Grudo',
            'kecamatan' => 'Ngawi',
            'kabupaten' => 'Ngawi',
            'provinsi' => 'Jawa Timur',
            'nama_ketua_pkk' => '',
            'nama_kepala_desa' => '',
            'nama_aplikasi' => 'Pendataan Dasawisma',
            'kontak_admin' => '085735089098',
        ];
        foreach ($identitas as $kunci => $nilai) {
            Pengaturan::simpan($kunci, $nilai);
        }

        $desa = Wilayah::query()->where('tingkat', 'DESA')->orderBy('id')->first()
            ?? Wilayah::create(['induk_id' => null, 'tingkat' => 'DESA', 'nama' => 'Grudo']);

        // Nama dusun mengikuti data lama Desa Grudo. Dusun yang belum memiliki
        // RT/RW tetap dibuat sebagai kerangka; Admin Desa melengkapinya lewat
        // halaman Wilayah sebelum menempatkan Dasawisma.
        $dusun = [];
        foreach (['Armed', 'Brangol', 'Cupo', 'Grudo', 'Mojorejo', 'Ngronggi', 'Pojok'] as $nama) {
            $dusun[$nama] = Wilayah::firstOrCreate([
                'induk_id' => $desa->id,
                'tingkat' => 'DUSUN',
                'nama' => $nama,
            ]);
        }

        // Dusun Ngronggi sudah memiliki tiga kelompok Dasawisma: Pergiwati 1–3.
        $rw = Wilayah::firstOrCreate([
            'induk_id' => $dusun['Ngronggi']->id,
            'tingkat' => 'RW',
            'nama' => '01',
        ]);
        $rt = Wilayah::firstOrCreate([
            'induk_id' => $rw->id,
            'tingkat' => 'RT',
            'nama' => '01',
        ]);

        foreach (['Pergiwati 1', 'Pergiwati 2', 'Pergiwati 3'] as $nama) {
            Wilayah::firstOrCreate([
                'induk_id' => $rt->id,
                'tingkat' => 'DASAWISMA',
                'nama' => $nama,
            ]);
        }
    }
}
