<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Keluarga;
use App\Models\Pengaturan;
use App\Models\Peristiwa;
use App\Models\Wilayah;
use App\Services\EksporWorkbookService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Workbook Excel adalah keluaran utama aplikasi ini. Uji ini menjaga agar
 * jumlah dan urutan sheet tidak bergeser dari berkas resmi TP PKK.
 */
class EksporWorkbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_workbook_berisi_31_sheet_sesuai_templat_resmi(): void
    {
        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);
        $dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);

        $keluarga = Keluarga::create([
            'dasawisma_id' => $dasawisma->id,
            'no_kk' => '3521091234560001',
            'nama_kepala' => 'Bambang Sutrisno',
            'jumlah_kk' => 2,
            'ikut_up2k' => true,
            'jenis_usaha_up2k' => 'Warung',
            'status_data' => 'TERDATA',
        ]);

        Anggota::create([
            'keluarga_id' => $keluarga->id,
            'urutan' => 0,
            'nama' => 'Bambang Sutrisno',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1985-05-10',
            'status_perkawinan' => 'Cerai Hidup',
            'status_dalam_keluarga' => 'Kepala Keluarga',
            'agama' => 'Lainnya',
            'pendidikan' => 'Belum Sekolah',
            'ikut_kelompok_belajar' => true,
            'jenis_kelompok_belajar' => 'Paket B',
            'berkebutuhan_khusus' => true,
            'ikut_pangan' => true,
            'ikut_sandang' => true,
            'ikut_perencanaan_sehat' => true,
        ]);

        $berkas = app(EksporWorkbookService::class)->buatWorkbook($dasawisma, now());

        $this->assertFileExists($berkas);

        $templat = IOFactory::load(storage_path('app/templat/kolom-dasawisma.xlsx'));
        $hasil = IOFactory::load($berkas);

        $this->assertCount(31, $templat->getSheetNames());
        $this->assertSame($templat->getSheetNames(), $hasil->getSheetNames());

        // Isian yang berasal dari kolom formulir resmi benar-benar masuk.
        $dataWarga = $hasil->getSheetByName('data warga ');
        $this->assertStringContainsString('■', (string) $dataWarga->getCell('E14')->getValue());
        $this->assertStringContainsString('■', (string) $dataWarga->getCell('B18')->getValue());
        $this->assertStringContainsString('■', (string) $dataWarga->getCell('B22')->getValue());
        $this->assertStringContainsString('■', (string) $dataWarga->getCell('C33')->getValue());

        $dataKeluarga = $hasil->getSheetByName('data keluarga');
        $this->assertSame(2, (int) $dataKeluarga->getCell('D16')->getValue());
        $this->assertStringContainsString('Warung', (string) $dataKeluarga->getCell('E39')->getValue());

        $catatan = $hasil->getSheetByName('catatan keluarga');
        $this->assertSame('V', $catatan->getCell('J15')->getValue());
        $this->assertSame('V', $catatan->getCell('O15')->getValue());
        $this->assertSame('V', $catatan->getCell('P15')->getValue());
        $this->assertSame('V', $catatan->getCell('R15')->getValue());

        $rekap = $hasil->getSheetByName('rekap cat data &keg.warga');
        $this->assertSame(2, (int) $rekap->getCell('C15')->getValue());
        $this->assertSame(1, (int) $rekap->getCell('N15')->getValue());

        // Rekap RT memisahkan jumlah rumah tangga (KRT) dari jumlah KK.
        $rekapRt = $hasil->getSheetByName('rekap cat data &keg.warga rt');
        $this->assertSame(1, (int) $rekapRt->getCell('C15')->getValue());
        $this->assertSame(2, (int) $rekapRt->getCell('D15')->getValue());
        $this->assertSame(1, (int) $rekapRt->getCell('O15')->getValue());

        @unlink($berkas);
    }

    public function test_rekap_bumil_hanya_memuat_peristiwa_bulan_laporan(): void
    {
        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);
        $dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);

        $keluarga = Keluarga::create([
            'dasawisma_id' => $dasawisma->id,
            'nama_kepala' => 'Bambang',
            'status_data' => 'TERDATA',
        ]);
        $ibu = Anggota::create([
            'keluarga_id' => $keluarga->id,
            'urutan' => 0,
            'nama' => 'Siti',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1990-01-01',
            'status_perkawinan' => 'Kawin',
            'status_dalam_keluarga' => 'Istri',
        ]);

        // Kelahiran bulan laporan dan kelahiran lama: hanya yang pertama boleh
        // tampil pada lembar rekap bumil bulanan.
        Peristiwa::create([
            'keluarga_id' => $keluarga->id, 'anggota_id' => $ibu->id, 'jenis' => 'KELAHIRAN',
            'tanggal' => '2026-12-01', 'nama_bayi' => 'Bayi Desember', 'jenis_kelamin_bayi' => 'P',
            'akte_kelahiran' => true,
        ]);
        Peristiwa::create([
            'keluarga_id' => $keluarga->id, 'anggota_id' => $ibu->id, 'jenis' => 'KELAHIRAN',
            'tanggal' => '2024-03-10', 'nama_bayi' => 'Anak Lama',
        ]);

        $berkas = app(EksporWorkbookService::class)->buatWorkbook($dasawisma, Carbon::parse('2026-12-02'));
        $hasil = IOFactory::load($berkas);
        $rekap = $hasil->getSheetByName('rekap bumil');

        $this->assertSame('Melahirkan', $rekap->getCell('D23')->getValue());
        $this->assertSame('Bayi Desember', $rekap->getCell('E23')->getValue());
        $this->assertNull($rekap->getCell('B24')->getValue());
        $this->assertSame(1, (int) $rekap->getCell('G30')->getValue());
        $this->assertSame(': 1', $rekap->getCell('C34')->getValue());

        @unlink($berkas);
    }

    public function test_seluruh_formulir_dan_rekap_terisi_dari_satu_keluarga_lengkap(): void
    {
        Pengaturan::simpan('nama_desa', 'Grudo');
        Pengaturan::simpan('kecamatan', 'Ngawi');
        Pengaturan::simpan('kabupaten', 'Ngawi');
        Pengaturan::simpan('provinsi', 'Jawa Timur');

        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Ngronggi']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);
        $dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);

        $keluarga = Keluarga::create([
            'dasawisma_id' => $dasawisma->id,
            'no_kk' => '3521091234560077',
            'nama_kepala' => 'Bambang Sutrisno',
            'jumlah_kk' => 2,
            'alamat' => 'RT 01 Dusun Ngronggi',
            'makanan_pokok' => 'Jagung',
            'punya_jamban' => true,
            'jenis_jamban' => 'Leher angsa',
            'jumlah_jamban' => 2,
            'sumber_air' => 'PDAM',
            'tempat_sampah' => true,
            'saluran_air_limbah' => true,
            'kriteria_rumah' => 'Sehat',
            'ikut_up2k' => true,
            'jenis_usaha_up2k' => 'Warung',
            'usaha_kesehatan_lingkungan' => true,
            'status_data' => 'TERDATA',
        ]);

        $kepala = Anggota::create([
            'keluarga_id' => $keluarga->id,
            'urutan' => 0,
            'no_registrasi' => 'A-01',
            'nik' => '3521091234560077',
            'nama' => 'Bambang Sutrisno',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Ngawi',
            'tanggal_lahir' => '1985-05-10',
            'status_perkawinan' => 'Kawin',
            'status_dalam_keluarga' => 'Kepala Keluarga',
            'agama' => 'Islam',
            'pendidikan' => 'SMA',
            'pekerjaan' => 'Guru',
            'akseptor_kb' => true,
            'jenis_kb' => 'MOP',
            'ikut_posyandu' => true,
            'frekuensi_posyandu' => 'Setiap bulan',
            'ikut_bkb' => true,
            'punya_tabungan' => true,
            'ikut_kelompok_belajar' => true,
            'jenis_kelompok_belajar' => 'Paket B',
            'ikut_paud' => false,
            'ikut_koperasi' => true,
            'jenis_koperasi' => 'Simpan Pinjam',
            'berkebutuhan_khusus' => true,
            'ikut_pangan' => true,
            'ikut_sandang' => true,
            'ikut_perencanaan_sehat' => true,
        ]);

        foreach (['Kerjabakti' => 'Kerja bakti RT', 'Arisan' => 'Rutin tiap bulan'] as $namaKegiatan => $keterangan) {
            $kepala->kegiatan()->create([
                'kegiatan' => $namaKegiatan,
                'ikut' => true,
                'keterangan' => $keterangan,
            ]);
        }

        $istri = Anggota::create([
            'keluarga_id' => $keluarga->id,
            'urutan' => 1,
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1990-02-14',
            'status_perkawinan' => 'Kawin',
            'status_dalam_keluarga' => 'Istri',
            'agama' => 'Islam',
            'pendidikan' => 'SMP',
            'pekerjaan' => 'Ibu Rumah Tangga',
        ]);

        Anggota::create([
            'keluarga_id' => $keluarga->id,
            'urutan' => 2,
            'nama' => 'Nadia Sutrisno',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(2)->toDateString(),
            'status_perkawinan' => 'Belum Kawin',
            'status_dalam_keluarga' => 'Anak',
            'agama' => 'Islam',
            'pendidikan' => 'Belum Sekolah',
            'pekerjaan' => null,
            'ikut_posyandu' => true,
            'ikut_paud' => true,
        ]);

        $keluarga->hatinyaPkk()->create(['kategori' => 'Tanaman Sayur', 'komoditi' => 'Cabai', 'jumlah' => '10 polybag']);
        $keluarga->industriRumahTangga()->create(['kategori' => 'Makanan', 'komoditi' => 'Keripik', 'jumlah' => '20 bungkus']);

        Peristiwa::create([
            'keluarga_id' => $keluarga->id,
            'anggota_id' => $istri->id,
            'jenis' => 'KELAHIRAN',
            'tanggal' => now()->startOfMonth()->toDateString(),
            'nama_bayi' => 'Bayi Uji',
            'jenis_kelamin_bayi' => 'P',
            'akte_kelahiran' => true,
        ]);

        $berkas = app(EksporWorkbookService::class)->buatWorkbook($dasawisma, now());
        $hasil = IOFactory::load($berkas);

        $this->assertCount(31, $hasil->getSheetNames());

        /* ---------- 1. Enam formulir keluarga ---------- */

        $dataWarga = $hasil->getSheetByName('data warga ');
        $this->assertStringContainsString('Melati', (string) $dataWarga->getCell('B5')->getValue());
        $this->assertStringContainsString('Bambang Sutrisno', (string) $dataWarga->getCell('B6')->getValue());
        $this->assertStringContainsString('A-01', (string) $dataWarga->getCell('B7')->getValue());
        $this->assertStringContainsString('Bambang Sutrisno', (string) $dataWarga->getCell('B9')->getValue());
        $this->assertStringContainsString('■ Laki Laki', (string) $dataWarga->getCell('B11')->getValue());
        $this->assertStringContainsString('Desa/Kel Grudo', (string) $dataWarga->getCell('B20')->getValue());
        $this->assertStringContainsString('Jawa Timur', (string) $dataWarga->getCell('B21')->getValue());
        $this->assertStringContainsString('■', (string) $dataWarga->getCell('C33')->getValue());
        $this->assertStringContainsString('■ Ya', (string) $dataWarga->getCell('B27')->getValue());
        $this->assertStringContainsString('Jenis Akseptor KB: MOP', (string) $dataWarga->getCell('C27')->getValue());
        $this->assertStringContainsString('Jenis Koperasi: Simpan Pinjam', (string) $dataWarga->getCell('C35')->getValue());

        $kegiatan = $hasil->getSheetByName('kegiatan warga');
        foreach (range(5, 11) as $baris) {
            $this->assertContains(
                $kegiatan->getCell('C' . $baris)->getValue(),
                ['Y', 'T'],
                'Baris kegiatan ' . $baris . ' harus berisi Y atau T.',
            );
        }
        $this->assertSame('Y', $kegiatan->getCell('C6')->getValue());
        $this->assertSame('Y', $kegiatan->getCell('C10')->getValue());
        $this->assertSame('Rutin tiap bulan', $kegiatan->getCell('D10')->getValue());

        $dataKeluarga = $hasil->getSheetByName('data keluarga');
        $this->assertStringContainsString('Bambang Sutrisno', (string) $dataKeluarga->getCell('D11')->getValue());
        $this->assertSame(3, (int) $dataKeluarga->getCell('D12')->getValue());
        $this->assertSame(1, (int) $dataKeluarga->getCell('E13')->getValue());
        $this->assertSame(2, (int) $dataKeluarga->getCell('E14')->getValue());
        $this->assertSame(2, (int) $dataKeluarga->getCell('D16')->getValue());
        $this->assertSame(1, (int) $dataKeluarga->getCell('B18')->getValue());
        $this->assertSame(1, (int) $dataKeluarga->getCell('D18')->getValue());
        $this->assertSame(1, (int) $dataKeluarga->getCell('F18')->getValue());
        $this->assertSame(2, (int) $dataKeluarga->getCell('J34')->getValue());
        $this->assertStringContainsString('Warung', (string) $dataKeluarga->getCell('E39')->getValue());
        $this->assertSame('Bambang Sutrisno', (string) $dataKeluarga->getCell('C24')->getValue());
        $this->assertSame('Siti Aminah', (string) $dataKeluarga->getCell('C25')->getValue());
        $this->assertSame('Nadia Sutrisno', (string) $dataKeluarga->getCell('C26')->getValue());

        $hatinya = $hasil->getSheetByName('hatinya pkk');
        $this->assertSame(1, (int) $hatinya->getCell('A7')->getValue());
        $this->assertSame('Tanaman Sayur', $hatinya->getCell('B7')->getValue());
        $this->assertSame('Cabai', $hatinya->getCell('C7')->getValue());
        $this->assertSame('10 polybag', $hatinya->getCell('D7')->getValue());

        $industri = $hasil->getSheetByName('industri rumah tangga');
        $this->assertSame('Makanan', $industri->getCell('B7')->getValue());
        $this->assertSame('Keripik', $industri->getCell('C7')->getValue());
        $this->assertSame('20 bungkus', $industri->getCell('D7')->getValue());

        $catatan = $hasil->getSheetByName('catatan keluarga');
        $this->assertStringContainsString('Bambang Sutrisno', (string) $catatan->getCell('D7')->getValue());
        $this->assertStringContainsString('Melati', (string) $catatan->getCell('D8')->getValue());
        $this->assertStringContainsString((string) now()->year, (string) $catatan->getCell('D9')->getValue());
        $this->assertSame('Bambang Sutrisno', (string) $catatan->getCell('B15')->getValue());
        $this->assertSame('Siti Aminah', (string) $catatan->getCell('B16')->getValue());
        $this->assertSame('V', $catatan->getCell('J15')->getValue());

        /* ---------- 2. Lima rekap data dan kegiatan warga ---------- */

        $rekap = $hasil->getSheetByName('rekap cat data &keg.warga');
        $this->assertSame(2, (int) $rekap->getCell('C15')->getValue());
        $this->assertSame(1, (int) $rekap->getCell('N15')->getValue());

        $rekapRt = $hasil->getSheetByName('rekap cat data &keg.warga rt');
        $this->assertSame(1, (int) $rekapRt->getCell('C15')->getValue());
        $this->assertSame(2, (int) $rekapRt->getCell('D15')->getValue());

        // Rekap data berjenjang: baris pertama tiap lembar adalah unit di
        // bawahnya (RT di lembar RW, RW di lembar dusun, dan seterusnya).
        $rekapRw = $hasil->getSheetByName('rekap cat data &keg.warga rw');
        $this->assertSame('01', $rekapRw->getCell('B15')->getValue());
        $this->assertSame(1, (int) $rekapRw->getCell('C15')->getValue());
        $this->assertSame(1, (int) $rekapRw->getCell('D15')->getValue());

        $rekapDsn = $hasil->getSheetByName('rekap cat data &keg.warga dsn');
        $this->assertSame('01', $rekapDsn->getCell('B15')->getValue());
        $this->assertSame(1, (int) $rekapDsn->getCell('C15')->getValue());
        $this->assertSame(1, (int) $rekapDsn->getCell('D15')->getValue());

        $rekapDesa = $hasil->getSheetByName('rekap cat data &keg.warga desa');
        $this->assertSame('Grudo', $rekapDesa->getCell('D5')->getValue());
        $this->assertSame('Ngronggi', $rekapDesa->getCell('B15')->getValue());
        $this->assertSame(1, (int) $rekapDesa->getCell('C15')->getValue());
        $this->assertSame(1, (int) $rekapDesa->getCell('D15')->getValue());
        $this->assertSame(1, (int) $rekapDesa->getCell('E15')->getValue());

        foreach ([
            'rekap cat data &keg.warga rw',
            'rekap cat data &keg.warga dsn',
            'rekap cat data &keg.warga desa',
        ] as $namaSheet) {
            $this->assertNotNull($hasil->getSheetByName($namaSheet), $namaSheet . ' harus ada.');
        }

        /* ---------- 3. Lima rekap ibu hamil ---------- */

        $rekapBumil = $hasil->getSheetByName('rekap bumil');
        $this->assertStringContainsString('Melati', (string) $rekapBumil->getCell('F9')->getValue());
        $this->assertSame('Melahirkan', $rekapBumil->getCell('D23')->getValue());
        $this->assertSame('Bayi Uji', $rekapBumil->getCell('E23')->getValue());

        foreach (['rekap bumil rt', 'rekap bumil rw', 'rekap bumil dsn', 'rekap bumil desakelurahan'] as $namaSheet) {
            $this->assertNotNull($hasil->getSheetByName($namaSheet), $namaSheet . ' harus ada.');
        }

        // Rekap bulanan di tingkat RT sampai desa ikut menerima kelahiran
        // yang sama, bukan hanya lembar rekap dasawisma.
        $bumilRt = $hasil->getSheetByName('rekap bumil rt');
        $this->assertStringContainsString('RT 01', (string) $bumilRt->getCell('C9')->getValue());
        $this->assertSame('Grudo', $bumilRt->getCell('C10')->getValue());
        $this->assertSame('Melati', $bumilRt->getCell('B23')->getValue());
        $this->assertSame(1, (int) $bumilRt->getCell('D23')->getValue());

        $bumilRw = $hasil->getSheetByName('rekap bumil rw');
        $this->assertSame('01', $bumilRw->getCell('B15')->getValue());
        $this->assertSame(1, (int) $bumilRw->getCell('C15')->getValue());
        $this->assertSame(1, (int) $bumilRw->getCell('E15')->getValue());

        $bumilDsn = $hasil->getSheetByName('rekap bumil dsn');
        $this->assertSame('01', $bumilDsn->getCell('B15')->getValue());
        $this->assertSame(1, (int) $bumilDsn->getCell('C15')->getValue());
        $this->assertSame(1, (int) $bumilDsn->getCell('D15')->getValue());

        $bumilDesa = $hasil->getSheetByName('rekap bumil desakelurahan');
        $this->assertSame('Grudo', $bumilDesa->getCell('E10')->getValue());
        $this->assertSame('Ngronggi', $bumilDesa->getCell('B20')->getValue());
        $this->assertSame(1, (int) $bumilDesa->getCell('C20')->getValue());
        $this->assertSame(1, (int) $bumilDesa->getCell('D20')->getValue());

        /* ---------- 4. Lima belas lembar cara pengisian tetap utuh ---------- */

        $cara = array_values(array_filter(
            $hasil->getSheetNames(),
            // Templat resmi menulis satu lembar sebagai "cara pengisisan
            // data keluarga" (tanpa "n"), jadi cocokkan awalan "cara pengi".
            fn (string $nama): bool => str_starts_with($nama, 'cara pengi'),
        ));

        $this->assertCount(15, $cara);

        foreach ($cara as $namaSheet) {
            $sheet = $hasil->getSheetByName($namaSheet);
            $adaTeks = false;

            foreach ($sheet->toArray() as $baris) {
                foreach ($baris as $sel) {
                    if (is_string($sel) && trim($sel) !== '') {
                        $adaTeks = true;
                        break 2;
                    }
                }
            }

            $this->assertTrue($adaTeks, 'Lembar ' . $namaSheet . ' tidak boleh kosong.');
        }

        @unlink($berkas);
    }

    public function test_admin_dapat_mengunduh_workbook(): void
    {
        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);
        $dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);

        $admin = \App\Models\User::create([
            'name' => 'Admin Desa',
            'username' => 'admin',
            'email' => null,
            'password' => \Illuminate\Support\Facades\Hash::make('rahasia123'),
            'peran' => 'ADMIN',
            'dasawisma_id' => null,
        ]);

        $this->actingAs($admin);

        \Livewire\Livewire::test(\App\Filament\Pages\EksporWorkbook::class)
            ->callAction('unduh', data: [
                'wilayah_id' => $dasawisma->id,
                'tanggal' => now()->toDateString(),
            ])
            ->assertNotified()
            ->assertFileDownloaded('workbook-dasawisma-melati-' . now()->format('Y-m-d') . '.xlsx');
    }

    public function test_pilihan_keluarga_menentukan_isi_enam_lembar_formulir(): void
    {
        [$dasawisma] = $this->buatDasawisma();

        // Nama pertama sengaja berawalan A dan yang kedua S, sehingga keluarga
        // bawaan (pertama menurut abjad) berbeda dari keluarga yang dipilih.
        $bawaan = Keluarga::create([
            'dasawisma_id' => $dasawisma->id,
            'no_kk' => '3521091234560011',
            'nama_kepala' => 'Ahmad Fauzi',
            'jumlah_kk' => 1,
            'status_data' => 'TERDATA',
        ]);
        Anggota::create([
            'keluarga_id' => $bawaan->id,
            'urutan' => 0,
            'nama' => 'Ahmad Fauzi',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1980-01-01',
            'status_dalam_keluarga' => 'Kepala Keluarga',
        ]);

        $pilihan = Keluarga::create([
            'dasawisma_id' => $dasawisma->id,
            'no_kk' => '3521091234560012',
            'nama_kepala' => 'Siti Aminah',
            'jumlah_kk' => 1,
            'status_data' => 'TERDATA',
        ]);
        Anggota::create([
            'keluarga_id' => $pilihan->id,
            'urutan' => 0,
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1982-02-02',
            'status_dalam_keluarga' => 'Kepala Keluarga',
        ]);

        $this->actingAs($this->adminDesa());

        $komponen = \Livewire\Livewire::test(\App\Filament\Pages\EksporWorkbook::class)
            ->callAction('unduh', data: [
                'wilayah_id' => $dasawisma->id,
                'keluarga_id' => $pilihan->id,
                'tanggal' => now()->toDateString(),
            ]);

        $komponen->assertNotified()->assertFileDownloaded();

        $berkas = tempnam(sys_get_temp_dir(), 'uji-pilihan-keluarga-').'.xlsx';
        file_put_contents(
            $berkas,
            base64_decode(data_get($komponen->effects, 'download.content'))
        );

        try {
            $hasil = IOFactory::load($berkas);
            $dataWarga = $hasil->getSheetByName('data warga ');
            $dataKeluarga = $hasil->getSheetByName('data keluarga');

            $this->assertStringContainsString('Siti Aminah', (string) $dataWarga->getCell('B6')->getValue());
            $this->assertStringNotContainsString('Ahmad Fauzi', (string) $dataWarga->getCell('B6')->getValue());
            $this->assertStringContainsString('Siti Aminah', (string) $dataKeluarga->getCell('D11')->getValue());
        } finally {
            @unlink($berkas);
        }
    }

    public function test_keluarga_dari_kelompok_dasawisma_lain_ditolak(): void
    {
        [$dasawisma] = $this->buatDasawisma();
        $dasawismaLain = Wilayah::create([
            'induk_id' => $dasawisma->induk_id,
            'tingkat' => 'DASAWISMA',
            'nama' => 'Kenanga',
        ]);

        $keluargaLain = Keluarga::create([
            'dasawisma_id' => $dasawismaLain->id,
            'no_kk' => '3521091234560099',
            'nama_kepala' => 'Warga Lain',
            'jumlah_kk' => 1,
            'status_data' => 'TERDATA',
        ]);

        $this->actingAs($this->adminDesa());

        // Daftar pilihan keluarga hanya memuat keluarga pada kelompok yang
        // dipilih, jadi nilai dari kelompok lain ditolak sebelum workbook dibuat.
        \Livewire\Livewire::test(\App\Filament\Pages\EksporWorkbook::class)
            ->callAction('unduh', data: [
                'wilayah_id' => $dasawisma->id,
                'keluarga_id' => $keluargaLain->id,
                'tanggal' => now()->toDateString(),
            ])
            ->assertHasFormErrors(['keluarga_id'])
            ->assertNoFileDownloaded();
    }

    /** @return array{0: Wilayah} */
    private function buatDasawisma(): array
    {
        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);

        return [Wilayah::create([
            'induk_id' => $rt->id,
            'tingkat' => 'DASAWISMA',
            'nama' => 'Melati',
        ])];
    }

    private function adminDesa(): \App\Models\User
    {
        return \App\Models\User::create([
            'name' => 'Admin Desa',
            'username' => 'admin',
            'email' => null,
            'password' => \Illuminate\Support\Facades\Hash::make('rahasia123'),
            'peran' => 'ADMIN',
            'dasawisma_id' => null,
        ]);
    }
}
