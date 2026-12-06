<?php

namespace Tests\Feature;

use App\Filament\Resources\Keluargas\Pages\CreateKeluarga;
use App\Filament\Resources\Keluargas\Pages\ListKeluargas;
use App\Filament\Resources\Wilayahs\Pages\CreateWilayah;
use App\Filament\Widgets\PersiapanDesa;
use App\Models\Periode;
use App\Models\Pengaturan;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\FormKeluarga;
use App\Support\KelengkapanKeluarga;
use App\Support\Panduan;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Menguji penyempurnaan panel: checklist persiapan desa, pohon wilayah,
 * kartu ringkasan yang dapat ditekan, penghitung kelengkapan formulir,
 * tombol Panduan, dan lencana keadaan periode.
 *
 * Uji ini sengaja memakai kalimat yang benar-benar dilihat pengguna, bukan
 * nama kelas, supaya perubahan label yang membingungkan langsung ketahuan.
 */
class PenyempurnaanPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Wilayah $desa;

    private Wilayah $dusun;

    private Wilayah $dasawisma;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $this->dusun = Wilayah::create(['induk_id' => $this->desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $this->dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);

        $this->dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);

        $this->admin = User::create([
            'name' => 'Admin Desa',
            'username' => 'admin',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'ADMIN',
        ]);
    }

    /* ---------------- Checklist persiapan desa ---------------- */

    public function test_dasbor_admin_menampilkan_checklist_persiapan_di_atas(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('Persiapan desa')
            ->assertSee('1/4 langkah')
            ->assertSee('Atur sekarang')
            ->assertSee('Isi identitas desa')
            ->assertSee('Susun wilayah')
            ->assertSee('Buat akun petugas')
            ->assertSee('Buat periode');
    }

    public function test_checklist_menghitung_langkah_dari_data_yang_sudah_ada(): void
    {
        Pengaturan::simpan('nama_desa', 'Grudo');
        Pengaturan::simpan('kecamatan', 'Ngawi');

        User::create([
            'name' => 'Kader Melati',
            'username' => 'kader.melati',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'KADER',
            'dasawisma_id' => $this->dasawisma->id,
        ]);

        Periode::create([
            'nama' => '2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);

        $this->actingAs($this->admin);

        Livewire::test(PersiapanDesa::class)
            ->assertSee('4/4 langkah')
            ->assertSee('Persiapan desa selesai')
            ->assertSee('Sembunyikan checklist');
    }

    public function test_checklist_dapat_disembunyikan_setelah_selesai(): void
    {
        Pengaturan::simpan('nama_desa', 'Grudo');
        Pengaturan::simpan('kecamatan', 'Ngawi');
        Periode::create([
            'nama' => '2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
        User::create([
            'name' => 'Pengurus PKK',
            'username' => 'pengurus',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS',
            'wilayah_id' => $this->dusun->id,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(PersiapanDesa::class)
            ->call('sembunyikan')
            ->assertSet('disembunyikan', true);

        $this->assertSame('1', Pengaturan::ambil('persiapan_disembunyikan'));

        $this->get('/admin')->assertOk()->assertDontSee('Persiapan desa');
    }

    public function test_checklist_tidak_tampil_untuk_kader(): void
    {
        $kader = User::create([
            'name' => 'Kader Melati',
            'username' => 'kader.melati',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'KADER',
            'dasawisma_id' => $this->dasawisma->id,
        ]);

        $this->actingAs($kader);

        $this->get('/admin')->assertOk()->assertDontSee('Persiapan desa');
    }

    /* ---------------- Pohon wilayah ---------------- */

    public function test_pohon_wilayah_hanya_tampil_di_halaman_wilayah(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin')->assertOk()->assertDontSee('Pohon wilayah');

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('Pohon wilayah')
            ->assertSee('Desa')
            ->assertSee('Krajan')
            ->assertSee('5 wilayah')
            ->assertSee('+ Tambah bawahan')
            ->assertSee('Tambah bawahan di bawah Krajan');
    }

    public function test_tambah_bawahan_mengisi_jenjang_dan_induk_secara_otomatis(): void
    {
        $this->actingAs($this->admin);

        Livewire::withQueryParams(['induk_id' => $this->dusun->id])
            ->test(CreateWilayah::class)
            ->assertSchemaStateSet([
                'tingkat' => 'RW',
                'induk_id' => $this->dusun->id,
            ]);
    }

    /* ---------------- Kartu ringkasan dan penyaringan ---------------- */

    public function test_kartu_ringkasan_menautkan_ke_daftar_yang_sudah_tersaring(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin')
            ->assertOk()
            ->assertSee('filters%5Bkategori%5D%5Bvalue%5D=balita', escape: false)
            ->assertSee('filters%5Bkategori%5D%5Bvalue%5D=wus', escape: false)
            ->assertSee('filters%5Bkategori%5D%5Bvalue%5D=lansia', escape: false)
            ->assertSee('kpi-tanya');
    }

    public function test_filter_kategori_menyaring_keluarga_dengan_anggota_sesuai_usia(): void
    {
        $berbalita = FormKeluarga::buat([
            'dasawisma_id' => $this->dasawisma->id,
            'nama_kepala' => 'Keluarga Balita',
            'anggota' => [[
                'nama' => 'Anak Balita',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => now()->subYears(2)->toDateString(),
            ]],
        ]);

        $berlansia = FormKeluarga::buat([
            'dasawisma_id' => $this->dasawisma->id,
            'nama_kepala' => 'Keluarga Lansia',
            'anggota' => [[
                'nama' => 'Kakek Lansia',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => now()->subYears(70)->toDateString(),
            ]],
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListKeluargas::class)
            ->assertCanSeeTableRecords([$berbalita, $berlansia])
            ->set('tableFilters.kategori.value', 'balita')
            ->assertCanSeeTableRecords([$berbalita])
            ->assertCanNotSeeTableRecords([$berlansia])
            ->set('tableFilters.kategori.value', 'lansia')
            ->assertCanSeeTableRecords([$berlansia])
            ->assertCanNotSeeTableRecords([$berbalita]);
    }

    /* ---------------- Kelengkapan formulir keluarga ---------------- */

    public function test_formulir_keluarga_baru_menampilkan_penghitung_bagian(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateKeluarga::class)
            ->assertSee('0/5 bagian terisi')
            ->assertSee('Bagian A: Keluarga')
            ->assertSee('Bagian B dan C: Anggota')
            ->assertSee('Bagian E: Rumah');
    }

    public function test_penghitung_kelengkapan_menandai_bagian_wajib(): void
    {
        $kosong = KelengkapanKeluarga::dari([]);

        $this->assertSame(0, $kosong['selesai']);
        $this->assertSame(0, $kosong['wajib_selesai']);

        $lengkap = KelengkapanKeluarga::dari([
            'dasawisma_id' => 1,
            'nama_kepala' => 'Bambang',
            'anggota' => [['nama' => 'Bambang', 'tanggal_lahir' => '1985-05-10']],
            'makanan_pokok' => 'Beras',
            'hatinya' => [],
            'industri' => [],
            'peristiwa' => [],
        ]);

        $this->assertSame(3, $lengkap['selesai']);
        $this->assertSame(3, $lengkap['wajib_selesai']);
        $this->assertTrue($lengkap['terisi']['A']);
        $this->assertTrue($lengkap['terisi']['B']);
        $this->assertTrue($lengkap['terisi']['E']);
        $this->assertFalse($lengkap['terisi']['F']);
    }

    /* ---------------- Tombol Panduan ---------------- */

    public function test_tombol_panduan_tampil_di_halaman_dan_berisi_langkah_yang_sesuai(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/keluarga')
            ->assertOk()
            ->assertSee('Panduan')
            ->assertSee('Mencari dan membuka data keluarga')
            ->assertSee('Tekan Tambah keluarga untuk mendata rumah tangga baru.');

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('Menyusun wilayah')
            ->assertSee('Tekan + Tambah bawahan pada baris induk.');
    }

    public function test_panduan_tidak_dikenal_mengembalikan_null(): void
    {
        $this->actingAs($this->admin);

        $this->assertNull(Panduan::untuk(null));
        $this->assertNull(Panduan::untuk('rute.yang.tidak.ada'));
        $this->assertSame('Dasbor Admin Desa', Panduan::untuk('filament.admin.pages.dashboard')['judul']);
    }

    /* ---------------- Lencana keadaan periode ---------------- */

    public function test_periode_memakai_label_keadaan_bahasa_indonesia(): void
    {
        $aktif = Periode::create([
            'nama' => 'Berjalan',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
        ]);
        $terkunci = Periode::create([
            'nama' => 'Dikunci',
            'tanggal_mulai' => now()->subDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'terkunci' => true,
        ]);
        $selesai = Periode::create([
            'nama' => 'Lewat',
            'tanggal_mulai' => now()->subYears(2)->toDateString(),
            'tanggal_selesai' => now()->subYear()->toDateString(),
        ]);
        $belum = Periode::create([
            'nama' => 'Nanti',
            'tanggal_mulai' => now()->addMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(2)->toDateString(),
        ]);

        $this->assertSame('Aktif', $aktif->statusLabel());
        $this->assertSame('Terkunci', $terkunci->statusLabel());
        $this->assertSame('Selesai', $selesai->statusLabel());
        $this->assertSame('Belum mulai', $belum->statusLabel());

        $this->assertSame('success', $aktif->statusColor());
        $this->assertSame('danger', $terkunci->statusColor());
        $this->assertSame('gray', $selesai->statusColor());
        $this->assertSame('warning', $belum->statusColor());

        $this->actingAs($this->admin);

        $this->get('/admin/pengaturan')
            ->assertOk()
            ->assertSee('Aktif')
            ->assertSee('Terkunci')
            ->assertSee('Selesai')
            ->assertSee('Belum mulai')
            ->assertSee('Kunci Periode')
            ->assertSee('Buka Kunci');
    }

    /* ---------------- Label tombol yang tegas ---------------- */

    public function test_label_tombol_memakai_kalimat_lengkap(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/keluarga/create')
            ->assertOk()
            ->assertSee('Simpan Data');

        $this->get('/admin/pengaturan')
            ->assertOk()
            ->assertSee('Buat Periode');

        $this->get('/admin/ekspor')
            ->assertOk()
            ->assertSee('Unduh Workbook (.xlsx)');
    }
}
