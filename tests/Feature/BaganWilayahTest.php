<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wilayah;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menguji halaman Wilayah yang hanya memakai Bagan Struktur.
 *
 * Admin Desa memakai bagan untuk menyusun cabang, mencari nama, dan menyaring
 * satu jenjang. Pengurus PKK hanya melihat cabang dalam lingkup tugasnya tanpa
 * tombol perubahan. Kader tidak boleh membuka halaman ini.
 */
class BaganWilayahTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pengurus;

    private User $kader;

    private Wilayah $desa;

    private Wilayah $dusun;

    private Wilayah $rw;

    private Wilayah $rt;

    private Wilayah $dasawisma;

    private Wilayah $dusunLuar;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $this->desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $this->dusun = Wilayah::create([
            'induk_id' => $this->desa->id,
            'tingkat' => 'DUSUN',
            'nama' => 'Krajan',
        ]);
        $this->rw = Wilayah::create([
            'induk_id' => $this->dusun->id,
            'tingkat' => 'RW',
            'nama' => '01',
        ]);
        $this->rt = Wilayah::create([
            'induk_id' => $this->rw->id,
            'tingkat' => 'RT',
            'nama' => '01',
        ]);
        $this->dasawisma = Wilayah::create([
            'induk_id' => $this->rt->id,
            'tingkat' => 'DASAWISMA',
            'nama' => 'Melati',
        ]);

        $this->dusunLuar = Wilayah::create([
            'induk_id' => $this->desa->id,
            'tingkat' => 'DUSUN',
            'nama' => 'Ngronggi',
        ]);

        $this->admin = User::create([
            'name' => 'Admin Desa',
            'username' => 'admin',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'ADMIN',
        ]);

        $this->pengurus = User::create([
            'name' => 'Pengurus Krajan',
            'username' => 'pengurus.krajan',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS',
            'wilayah_id' => $this->dusun->id,
        ]);

        $this->kader = User::create([
            'name' => 'Kader Melati',
            'username' => 'kader.melati',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'KADER',
            'dasawisma_id' => $this->dasawisma->id,
        ]);
    }

    public function test_admin_melihat_bagan_struktur_secara_bawaan(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('Bagan Struktur Wilayah')
            ->assertSee('Krajan')
            ->assertSee('Ngronggi')
            ->assertSee('+ Tambah bawahan')
            ->assertSee('Tambah bawahan di bawah Krajan')
            ->assertDontSee('wilayah-mode-toggle', false)
            ->assertDontSee('Nama wilayah');
    }

    public function test_saringan_jenjang_tersedia_pada_bagan(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('data-hint-target="wilayah-jenjang"', false)
            ->assertSee('Semua jenjang')
            ->assertSee('Saring menurut jenjang', false);
    }

    public function test_pengurus_melihat_cabang_dalam_lingkupnya_tanpa_tombol_perubahan(): void
    {
        $this->actingAs($this->pengurus);

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('Bagan Struktur Wilayah')
            ->assertSee('Hanya baca')
            ->assertSee('Krajan')
            ->assertSee('Melati')
            ->assertDontSee('Ngronggi')
            ->assertDontSee('Tambah bawahan di bawah Krajan')
            ->assertDontSee('Tambah bawahan di bawah RW');
    }

    public function test_kader_tidak_dapat_membuka_halaman_wilayah(): void
    {
        $this->actingAs($this->kader)
            ->get('/admin/wilayah')
            ->assertForbidden();
    }

    public function test_cabang_yang_belum_punya_turunan_ditandai(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('Belum ada RW');
    }

    public function test_ringkasan_menghitung_turunan_dan_keluarga(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/wilayah')
            ->assertOk()
            ->assertSee('1 RW')
            ->assertSee('1 RT')
            ->assertSee('1 Dasawisma');
    }
}
