<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Keluarga;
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
}
