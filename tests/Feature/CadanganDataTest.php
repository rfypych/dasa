<?php

namespace Tests\Feature;

use App\Exceptions\CadanganTidakSahException;
use App\Filament\Pages\CadanganData;
use App\Models\Anggota;
use App\Models\HatinyaPkk;
use App\Models\IndustriRumahTangga;
use App\Models\KegiatanAnggota;
use App\Models\Keluarga;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\Peristiwa;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\CadanganDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cadangan data adalah berkas SQL biasa yang bisa dipulihkan lewat aplikasi
 * atau phpMyAdmin. Uji ini menjaga isi berkas, urutan pernyataan yang aman
 * untuk kunci asing, penolakan berkas rusak/asing, dan pemulihan satu
 * transaksi.
 */
class CadanganDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadangan_memuat_tabel_data_dan_bukan_tabel_akun(): void
    {
        $this->buatDataContoh();

        $sql = app(CadanganDataService::class)->buat();

        $this->assertStringStartsWith('-- Cadangan data DASA', $sql);
        $this->assertStringContainsString('-- versi-format: '.CadanganDataService::VERSI_FORMAT, $sql);
        $this->assertStringContainsString('-- mesin: '.DB::connection()->getDriverName(), $sql);
        $this->assertStringContainsString('-- sha256: ', $sql);
        $this->assertStringContainsString('INSERT INTO `keluarga`', $sql);

        // SQLite menyimpan teks sebagai heksadesimal agar escape-nya pasti;
        // MySQL menulis teks apa adanya.
        $nama = DB::connection()->getDriverName() === 'sqlite'
            ? bin2hex('Bambang Sutrisno')
            : 'Bambang Sutrisno';

        $this->assertStringContainsString($nama, $sql);

        // Akun dan data pribadi akun tidak ikut, begitu pula tabel sistem.
        foreach (['`users`', '`riwayat`', '`draf_formulir`', '`sessions`', '`cache`', '`jobs`', '`migrations`'] as $tabel) {
            $this->assertStringNotContainsString($tabel, $sql, $tabel.' tidak boleh ikut dicadangkan.');
        }
    }

    public function test_urutan_pernyataan_aman_untuk_kunci_asing(): void
    {
        $this->buatDataContoh();

        $sql = app(CadanganDataService::class)->buat();
        $posisi = fn (string $cari): int|false => strpos($sql, $cari);

        // Hapus dari anak ke induk.
        $this->assertLessThan($posisi('DELETE FROM `keluarga`'), $posisi('DELETE FROM `anggota`'));
        $this->assertLessThan($posisi('DELETE FROM `anggota`'), $posisi('DELETE FROM `kegiatan_anggota`'));
        $this->assertLessThan($posisi('DELETE FROM `wilayah`'), $posisi('DELETE FROM `keluarga`'));

        // Isi dari induk ke anak.
        $this->assertLessThan($posisi('INSERT INTO `keluarga`'), $posisi('INSERT INTO `wilayah`'));
        $this->assertLessThan($posisi('INSERT INTO `anggota`'), $posisi('INSERT INTO `keluarga`'));
        $this->assertLessThan($posisi('INSERT INTO `kegiatan_anggota`'), $posisi('INSERT INTO `anggota`'));
    }

    public function test_pemulihan_mengembalikan_seluruh_data(): void
    {
        $this->buatDataContoh();
        $sebelum = $this->isiSemuaTabel();

        $sql = app(CadanganDataService::class)->buat();

        foreach (array_reverse(CadanganDataService::TABEL) as $tabel) {
            DB::table($tabel)->delete();
        }

        $this->assertSame(0, DB::table('keluarga')->count());

        $hasil = app(CadanganDataService::class)->pulihkan($sql);

        $this->assertEquals($sebelum, $this->isiSemuaTabel());
        $this->assertSame(array_sum($hasil['baris']), $hasil['total']);
        $this->assertGreaterThan(0, $hasil['total']);
    }

    public function test_cadangan_yang_diubah_ditolak_tanpa_menyentuh_data(): void
    {
        $this->buatDataContoh();
        $sebelum = $this->isiSemuaTabel();

        $sql = str_replace('DELETE FROM `keluarga`', 'DELETE  FROM `keluarga`', app(CadanganDataService::class)->buat());

        try {
            app(CadanganDataService::class)->pulihkan($sql);
            $this->fail('Cadangan yang diubah seharusnya ditolak.');
        } catch (CadanganTidakSahException $e) {
            $this->assertStringContainsString('tidak cocok', $e->getMessage());
        }

        $this->assertEquals($sebelum, $this->isiSemuaTabel());
    }

    public function test_cadangan_dari_versi_atau_mesin_lain_ditolak(): void
    {
        $this->buatDataContoh();
        $dasar = app(CadanganDataService::class)->buat();

        $versiAsing = str_replace('-- versi-format: 1', '-- versi-format: 9', $dasar);

        try {
            app(CadanganDataService::class)->pulihkan($versiAsing);
            $this->fail('Versi asing seharusnya ditolak.');
        } catch (CadanganTidakSahException $e) {
            $this->assertStringContainsString('versi', $e->getMessage());
        }

        $mesinAsing = str_replace('-- mesin: sqlite', '-- mesin: mysql', $dasar);
        $mesinAsing = $this->perbaruiChecksum($mesinAsing);

        try {
            app(CadanganDataService::class)->pulihkan($mesinAsing);
            $this->fail('Cadangan dari mesin lain seharusnya ditolak.');
        } catch (CadanganTidakSahException $e) {
            $this->assertStringContainsString('basis data', $e->getMessage());
        }
    }

    public function test_pernyataan_di_luar_daftar_tabel_ditolak(): void
    {
        $this->buatDataContoh();
        $sebelum = $this->isiSemuaTabel();

        $sql = str_replace(
            CadanganDataService::PENANDA_ISI."\n",
            CadanganDataService::PENANDA_ISI."\nDROP TABLE `keluarga`;\n",
            app(CadanganDataService::class)->buat()
        );

        try {
            app(CadanganDataService::class)->pulihkan($this->perbaruiChecksum($sql));
            $this->fail('Pernyataan di luar daftar tabel seharusnya ditolak.');
        } catch (CadanganTidakSahException $e) {
            $this->assertStringContainsString('Baris ke-', $e->getMessage());
        }

        $this->assertEquals($sebelum, $this->isiSemuaTabel());
    }

    public function test_kegagalan_di_tengah_pemulihan_membatalkan_seluruh_perubahan(): void
    {
        $this->buatDataContoh();
        $sebelum = $this->isiSemuaTabel();

        $dasar = app(CadanganDataService::class)->buat();
        $barisKeluarga = collect(explode("\n", $dasar))
            ->first(fn (string $baris): bool => str_starts_with($baris, 'INSERT INTO `keluarga`'));

        // Baris ganda pada kunci primer: pernyataan terakhir gagal setelah
        // data lain sempat dimasukkan.
        $sql = $this->perbaruiChecksum(rtrim($dasar)."\n".$barisKeluarga."\n");

        try {
            app(CadanganDataService::class)->pulihkan($sql);
            $this->fail('Pemulihan dengan baris ganda seharusnya gagal.');
        } catch (\Throwable $e) {
            $this->assertNotInstanceOf(CadanganTidakSahException::class, $e);
        }

        $this->assertEquals($sebelum, $this->isiSemuaTabel());
    }

    public function test_nama_berkas_cadangan_berakhiran_sql(): void
    {
        $nama = app(CadanganDataService::class)->namaBerkas();

        $this->assertStringStartsWith('dasa-cadangan-', $nama);
        $this->assertStringEndsWith('.sql', $nama);
    }

    public function test_admin_dapat_mengunduh_cadangan(): void
    {
        $this->buatDataContoh();
        $this->actingAs($this->pengguna('ADMIN'));

        $komponen = Livewire::test(CadanganData::class)
            ->callAction('unduh')
            ->assertNotified()
            ->assertFileDownloaded();

        $isi = base64_decode((string) data_get($komponen->effects, 'download.content'));

        $this->assertStringContainsString('INSERT INTO `keluarga`', $isi);
        $this->assertStringContainsString('-- sha256: ', $isi);
    }

    public function test_pemulihan_lewat_halaman_mengembalikan_data(): void
    {
        $this->buatDataContoh();
        $sql = app(CadanganDataService::class)->buat();
        $this->actingAs($this->pengguna('ADMIN'));

        foreach (['kegiatan_anggota', 'peristiwa', 'hatinya_pkk', 'industri_rumah_tangga', 'anggota', 'keluarga'] as $tabel) {
            DB::table($tabel)->delete();
        }

        $this->assertSame(0, DB::table('keluarga')->count());

        $berkas = TemporaryUploadedFile::fake()->createWithContent('cadangan.sql', $sql);

        Livewire::test(CadanganData::class)
            ->callAction('pulihkan', data: ['berkas' => $berkas])
            ->assertNotified();

        $this->assertSame(2, DB::table('keluarga')->count());
        $this->assertSame(3, DB::table('anggota')->count());
    }

    public function test_halaman_cadangan_ditolak_untuk_kader(): void
    {
        $this->actingAs($this->pengguna('KADER'))->get('/admin/cadangan')->assertForbidden();
    }

    public function test_halaman_cadangan_ditolak_untuk_pengurus(): void
    {
        $this->actingAs($this->pengguna('PENGURUS'))->get('/admin/cadangan')->assertForbidden();
    }

    public function test_halaman_cadangan_dibuka_untuk_admin(): void
    {
        $this->actingAs($this->pengguna('ADMIN'))
            ->get('/admin/cadangan')
            ->assertOk()
            ->assertSee('Cadangan &amp; pulihkan', false)
            ->assertSee('Unduh cadangan');
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    private function isiSemuaTabel(): array
    {
        $isi = [];

        foreach (CadanganDataService::TABEL as $tabel) {
            $isi[$tabel] = DB::table($tabel)->orderBy('id')->get()
                ->map(fn ($baris): array => (array) $baris)
                ->all();
        }

        return $isi;
    }

    private function perbaruiChecksum(string $sql): string
    {
        $penanda = CadanganDataService::PENANDA_ISI."\n";
        [$kepala, $isi] = explode($penanda, $sql, 2);

        $kepala = preg_replace('/^-- sha256: .*$/m', '-- sha256: '.hash('sha256', $isi), $kepala);

        return $kepala.$penanda.$isi;
    }

    private function pengguna(string $peran): User
    {
        return User::create([
            'name' => 'Uji '.$peran,
            'username' => strtolower($peran).'-'.uniqid(),
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => $peran,
            'dasawisma_id' => null,
        ]);
    }

    private function buatDataContoh(): void
    {
        Periode::create(['nama' => '2026', 'tanggal_mulai' => '2026-01-01', 'terkunci' => false]);
        Pengaturan::create(['kunci' => 'nama_desa', 'nilai' => 'Grudo']);

        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '02']);
        $dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);

        $bambang = Keluarga::create([
            'dasawisma_id' => $dasawisma->id,
            'no_kk' => '3521091234560001',
            'nama_kepala' => 'Bambang Sutrisno',
            'jumlah_kk' => 2,
            'catatan' => "Warga baru pindah.\nRumah dekat balai desa.",
            'status_data' => 'TERDATA',
        ]);

        $siti = Keluarga::create([
            'dasawisma_id' => $dasawisma->id,
            'no_kk' => '3521091234560002',
            'nama_kepala' => 'Siti Aminah',
            'status_data' => 'KERANGKA',
        ]);

        $anggotaBambang = Anggota::create([
            'keluarga_id' => $bambang->id,
            'urutan' => 0,
            'nama' => 'Bambang Sutrisno',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1985-05-10',
            'status_dalam_keluarga' => 'Kepala Keluarga',
            'ikut_koperasi' => true,
        ]);

        Anggota::create([
            'keluarga_id' => $bambang->id,
            'urutan' => 1,
            'nama' => 'Sri Wahyuni',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1988-03-02',
            'status_dalam_keluarga' => 'Istri',
            'ikut_pangan' => true,
        ]);

        Anggota::create([
            'keluarga_id' => $siti->id,
            'urutan' => 0,
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'status_dalam_keluarga' => 'Kepala Keluarga',
        ]);

        KegiatanAnggota::create([
            'anggota_id' => $anggotaBambang->id,
            'kegiatan' => 'Gotong royong',
            'ikut' => true,
            'keterangan' => 'Kerja bakti bulanan',
        ]);

        HatinyaPkk::create([
            'keluarga_id' => $bambang->id,
            'kategori' => 'Pangan',
            'komoditi' => 'Cabai',
            'jumlah' => '10 batang',
        ]);

        IndustriRumahTangga::create([
            'keluarga_id' => $bambang->id,
            'kategori' => 'Makanan',
            'komoditi' => 'Keripik',
        ]);

        Peristiwa::create([
            'keluarga_id' => $bambang->id,
            'anggota_id' => $anggotaBambang->id,
            'jenis' => 'KELAHIRAN',
            'tanggal' => '2026-02-14',
            'nama_bayi' => 'Raka',
            'jenis_kelamin_bayi' => 'L',
        ]);
    }
}
