<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Keluarga;
use App\Models\Peristiwa;
use App\Models\Wilayah;
use App\Services\RekapService;
use App\Services\StatusKehamilan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusDanRekapTest extends TestCase
{
    use RefreshDatabase;

    private Wilayah $dasawisma;

    private Keluarga $keluarga;

    private Anggota $ibu;

    protected function setUp(): void
    {
        parent::setUp();
        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);
        $this->dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);

        $this->keluarga = Keluarga::create([
            'dasawisma_id' => $this->dasawisma->id,
            'no_kk' => '3521091234560001',
            'nama_kepala' => 'Bambang Sutrisno',
            'status_data' => 'TERDATA',
            'punya_jamban' => true,
            'sumber_air' => 'Sumur Bor',
            'makanan_pokok' => 'Beras',
            'kriteria_rumah' => 'Sehat',
        ]);
        Anggota::create([
            'keluarga_id' => $this->keluarga->id, 'urutan' => 0, 'nama' => 'Bambang Sutrisno',
            'jenis_kelamin' => 'L', 'tanggal_lahir' => '1985-05-10',
            'status_perkawinan' => 'Kawin', 'status_dalam_keluarga' => 'Kepala Keluarga',
            'pendidikan' => 'SMA',
        ]);
        $this->ibu = Anggota::create([
            'keluarga_id' => $this->keluarga->id, 'urutan' => 1, 'nama' => 'Sri Wahyuni',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1990-03-20',
            'status_perkawinan' => 'Kawin', 'status_dalam_keluarga' => 'Istri',
            'pendidikan' => 'SMP',
        ]);
    }

    private function peristiwa(string $jenis, string $tanggal, array $tambahan = []): Peristiwa
    {
        return Peristiwa::create(array_merge([
            'keluarga_id' => $this->keluarga->id,
            'anggota_id' => $this->ibu->id,
            'jenis' => $jenis,
            'tanggal' => $tanggal,
        ], $tambahan));
    }

    public function test_status_hamil_sesudah_peristiwa_hamil(): void
    {
        $this->peristiwa('HAMIL', '2026-09-01');
        $st = StatusKehamilan::untukAnggota($this->ibu, Carbon::parse('2026-10-01'));
        $this->assertSame('HAMIL', $st['status']);
        $this->assertFalse($st['menyusui']);
    }

    public function test_nifas_lalu_menyusui_sesudah_melahirkan(): void
    {
        $this->peristiwa('HAMIL', '2026-01-10');
        $this->peristiwa('MELAHIRKAN', '2026-10-15', ['nama_bayi' => 'Bayi', 'jenis_kelamin_bayi' => 'P', 'akte_kelahiran' => true]);

        $nifas = StatusKehamilan::untukAnggota($this->ibu, Carbon::parse('2026-10-31'));
        $this->assertSame('NIFAS', $nifas['status']);
        $this->assertTrue($nifas['menyusui']);

        $menyusui = StatusKehamilan::untukAnggota($this->ibu, Carbon::parse('2026-12-01'));
        $this->assertNull($menyusui['status']);
        $this->assertTrue($menyusui['menyusui']);
    }

    public function test_berhenti_menyusui_menutup_status_menyusui(): void
    {
        $this->peristiwa('MELAHIRKAN', '2026-10-15');
        $this->peristiwa('MENYUSUI_SELESAI', '2027-03-01');
        $st = StatusKehamilan::untukAnggota($this->ibu, Carbon::parse('2027-04-01'));
        $this->assertFalse($st['menyusui']);
    }

    public function test_peristiwa_penutup_menang_pada_hari_yang_sama(): void
    {
        $this->peristiwa('HAMIL', '2026-05-01');
        $this->peristiwa('KEHAMILAN_SELESAI', '2026-05-01');
        $st = StatusKehamilan::untukAnggota($this->ibu, Carbon::parse('2026-05-02'));
        $this->assertNull($st['status']);
        $this->assertFalse($st['menyusui']);
    }

    public function test_rekap_menghitung_definisi_workbook(): void
    {
        Anggota::create([
            'keluarga_id' => $this->keluarga->id, 'urutan' => 2, 'nama' => 'Anak Laki',
            'jenis_kelamin' => 'L', 'tanggal_lahir' => '2023-06-01',
            'status_dalam_keluarga' => 'Anak', 'pendidikan' => 'Belum Sekolah',
        ]);
        Anggota::create([
            'keluarga_id' => $this->keluarga->id, 'urutan' => 3, 'nama' => 'Mbah Putri',
            'jenis_kelamin' => 'P', 'tanggal_lahir' => '1960-01-01',
            'status_dalam_keluarga' => 'Orang Tua', 'pendidikan' => 'Buta Huruf',
        ]);
        $this->peristiwa('HAMIL', '2026-09-01');

        $r = RekapService::untukTanggal(Carbon::parse('2026-10-01'))->ringkasanKeluarga($this->keluarga);
        $this->assertSame(1, $r['jumlah_kk']);
        $this->assertSame(4, $r['jumlah_anggota']);
        $this->assertSame(1, $r['balita']);
        $this->assertSame(1, $r['balita_laki_laki']);
        $this->assertSame(1, $r['wus']); // hanya Sri (30 th); Mbah Putri 66 th di luar 14-50
        $this->assertSame(1, $r['pus']);
        $this->assertSame(1, $r['lansia']);
        $this->assertSame(1, $r['tiga_buta']);
        $this->assertSame(1, $r['tiga_buta_perempuan']);
        $this->assertSame(1, $r['ibu_hamil']);
        $this->assertSame(1, $r['kk_punya_jamban']);

        $desa = Wilayah::where('tingkat', 'DESA')->first();
        $rDesa = RekapService::untukTanggal(Carbon::parse('2026-10-01'))->ringkasanWilayah($desa);
        $this->assertSame($r['jumlah_anggota'], $rDesa['jumlah_anggota']);
        $this->assertSame(1, $rDesa['ibu_hamil']);
    }

    public function test_statistik_bumil_per_bulan(): void
    {
        $this->peristiwa('MELAHIRKAN', '2026-10-15', ['nama_bayi' => 'Bayi', 'jenis_kelamin_bayi' => 'P', 'akte_kelahiran' => true]);
        $s = RekapService::untukTanggal(Carbon::parse('2026-10-31'))->statistikBumil([$this->dasawisma->id]);
        $this->assertSame(1, $s['melahirkan']);
        $this->assertSame(1, $s['nifas']);
        $this->assertSame(1, $s['bayi_lahir_perempuan']);
        $this->assertSame(1, $s['akte_ada']);

        $sLain = RekapService::untukTanggal(Carbon::parse('2026-12-01'))->statistikBumil([$this->dasawisma->id]);
        $this->assertSame(0, $sLain['melahirkan']); // kelahiran Oktober tidak dihitung pada Desember
    }
}
