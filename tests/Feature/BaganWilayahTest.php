<?php

namespace Tests\Feature;

use App\Filament\Resources\Wilayahs\Pages\ListWilayahs;
use App\Models\User;
use App\Models\Wilayah;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Menguji pilihan Daftar/Bagan Struktur pada halaman Wilayah.
 *
 * Admin Desa memakai bagan untuk menyusun cabang dan daftar untuk mencari
 * cepat. Pengurus PKK hanya melihat cabang dalam lingkup tugasnya tanpa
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
            ->assertSee('Bagan Struktur')
            ->assertSee('Daftar')
            ->assertSee('Krajan')
            ->assertSee('Ngronggi')
            ->assertSee('+ Tambah bawahan')
            ->assertSee('Tambah bawahan di bawah Krajan');
    }

    public function test_tombol_daftar_menampilkan_tabel_dan_menyembunyikan_bagan(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListWilayahs::class)
            ->assertSet('tampilan', 'bagan')
            ->assertSee('Bagan Struktur Wilayah')
            ->call('tampilkanDaftar')
            ->assertSet('tampilan', 'daftar')
            ->assertDontSee('Bagan Struktur Wilayah')
            ->assertSee('Nama wilayah')
            ->call('tampilkanBagan')
            ->assertSet('tampilan', 'bagan')
            ->assertSee('Bagan Struktur Wilayah')
            ->assertDontSee('Nama wilayah');
    }

    public function test_alamat_dapat_langsung_membuka_tampilan_daftar(): void
    {
        $this->actingAs($this->admin);

        Livewire::withQueryParams(['tampilan' => 'daftar'])
            ->test(ListWilayahs::class)
            ->assertSet('tampilan', 'daftar')
            ->assertSee('Nama wilayah')
            ->assertDontSee('Bagan Struktur Wilayah');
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
