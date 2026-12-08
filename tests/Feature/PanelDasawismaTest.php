<?php

namespace Tests\Feature;

use App\Filament\Auth\Login;
use App\Filament\Pages\EksporWorkbook;
use App\Filament\Pages\PengaturanDasawisma;
use App\Filament\Pages\RekapDasawisma;
use App\Filament\Resources\Keluargas\KeluargaResource;
use App\Filament\Resources\Keluargas\Pages\CreateKeluarga;
use App\Filament\Resources\Keluargas\Pages\EditKeluarga;
use App\Filament\Resources\Keluargas\Pages\ListKeluargas;
use App\Filament\Resources\Keluargas\Pages\ViewKeluarga;
use App\Filament\Resources\Penggunas\Pages\CreatePengguna;
use App\Filament\Resources\Penggunas\Pages\EditPengguna;
use App\Filament\Resources\Penggunas\Pages\ListPenggunas;
use App\Filament\Resources\Penggunas\PenggunaResource;
use App\Filament\Resources\Peristiwas\Pages\CreatePeristiwa;
use App\Filament\Resources\Peristiwas\Pages\ListPeristiwas;
use App\Filament\Resources\Wilayahs\Pages\CreateWilayah;
use App\Filament\Resources\Wilayahs\Pages\ListWilayahs;
use App\Models\Anggota;
use App\Models\KegiatanAnggota;
use App\Models\Keluarga;
use App\Models\Periode;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\FormKeluarga;
use App\Support\Panduan;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Menguji panel Filament: halaman terbuka, kewenangan per peran, penyimpanan
 * formulir berjenjang, dan ekspor workbook. Uji ini menjaga agar panel baru
 * berperilaku sama dengan formulir Blade yang digantikannya.
 */
class PanelDasawismaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kader;
    private Wilayah $dasawisma;
    private Wilayah $dasawismaLain;
    private Keluarga $keluarga;
    private Keluarga $keluargaLain;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');

        $desa = Wilayah::create(['tingkat' => 'DESA', 'nama' => 'Grudo']);
        $dusun = Wilayah::create(['induk_id' => $desa->id, 'tingkat' => 'DUSUN', 'nama' => 'Krajan']);
        $rw = Wilayah::create(['induk_id' => $dusun->id, 'tingkat' => 'RW', 'nama' => '01']);
        $rt = Wilayah::create(['induk_id' => $rw->id, 'tingkat' => 'RT', 'nama' => '01']);

        $this->dasawisma = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Melati']);
        $this->dasawismaLain = Wilayah::create(['induk_id' => $rt->id, 'tingkat' => 'DASAWISMA', 'nama' => 'Anggrek']);

        $this->admin = User::create([
            'name' => 'Admin Desa',
            'username' => 'admin',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'ADMIN',
            'dasawisma_id' => null,
        ]);

        $this->kader = User::create([
            'name' => 'Kader Melati',
            'username' => 'kader.melati',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'KADER',
            'dasawisma_id' => $this->dasawisma->id,
        ]);

        $this->keluarga = FormKeluarga::buat([
            'dasawisma_id' => $this->dasawisma->id,
            'no_kk' => '3521091234560001',
            'nama_kepala' => 'Bambang Sutrisno',
            'jumlah_kk' => 1,
            'alamat' => 'RT 01 RW 01',
            'anggota' => [
                [
                    'nama' => 'Bambang Sutrisno',
                    'jenis_kelamin' => 'L',
                    'tanggal_lahir' => '1985-05-10',
                    'status_perkawinan' => 'Kawin',
                    'status_dalam_keluarga' => 'Kepala Keluarga',
                    'kegiatan' => [
                        'arisan' => ['ikut' => true, 'keterangan' => 'Rutin tiap bulan'],
                    ],
                ],
            ],
            'hatinya' => [
                ['kategori' => 'Tanaman Sayur', 'komoditi' => 'Cabai', 'jumlah' => '10 polybag'],
            ],
        ]);

        $this->keluargaLain = FormKeluarga::buat([
            'dasawisma_id' => $this->dasawismaLain->id,
            'no_kk' => '3521091234560002',
            'nama_kepala' => 'Slamet Widodo',
            'jumlah_kk' => 1,
            'anggota' => [
                [
                    'nama' => 'Slamet Widodo',
                    'jenis_kelamin' => 'L',
                    'tanggal_lahir' => '1975-01-01',
                ],
            ],
        ]);
    }

    /* ---------------- Halaman dapat dibuka ---------------- */

    public function test_halaman_panel_dapat_dibuka_admin(): void
    {
        $this->get('/admin/login')->assertOk();

        $this->actingAs($this->admin);

        foreach ([
            '/admin',
            '/admin/keluarga',
            '/admin/keluarga/create',
            '/admin/keluarga/' . $this->keluarga->id,
            '/admin/keluarga/' . $this->keluarga->id . '/edit',
            '/admin/peristiwa',
            '/admin/peristiwa/create',
            '/admin/wilayah',
            '/admin/pengguna',
            '/admin/rekap',
            '/admin/ekspor',
            '/admin/pengaturan',
        ] as $alamat) {
            $this->get($alamat)->assertOk();
        }
    }

    public function test_halaman_panel_dapat_dibuka_kader(): void
    {
        $this->actingAs($this->kader);

        foreach ([
            '/admin',
            '/admin/keluarga',
            '/admin/keluarga/create',
            '/admin/keluarga/' . $this->keluarga->id,
            '/admin/keluarga/' . $this->keluarga->id . '/edit',
            '/admin/peristiwa',
            '/admin/rekap',
        ] as $alamat) {
            $this->get($alamat)->assertOk();
        }
    }

    public function test_halaman_khusus_admin_ditolak_untuk_kader(): void
    {
        $this->actingAs($this->kader);

        foreach (['/admin/wilayah', '/admin/pengguna', '/admin/ekspor', '/admin/pengaturan'] as $alamat) {
            $this->get($alamat)->assertForbidden();
        }
    }

    public function test_pendamping_wisma_tetap_tahu_halamannya_setelah_livewire_menggambar_ulang(): void
    {
        $permintaan = Request::create('/livewire-abc/update', 'POST', [
            'components' => [[
                'snapshot' => json_encode(['memo' => ['path' => 'admin/keluarga/create']]),
            ]],
        ]);

        $this->app->instance('request', $permintaan);

        $this->assertSame('filament.admin.resources.keluarga.create', Panduan::rutePanel());
    }

    public function test_pengingat_wisma_tampil_pada_setiap_langkah_formulir_keluarga(): void
    {
        $this->actingAs($this->kader);

        $tangkapan = Livewire::test(CreateKeluarga::class);

        foreach (Panduan::langkahKeluarga('KADER') as $butir) {
            $tangkapan->assertSee($butir['judul'])->assertSee($butir['isi']);
        }
    }

    public function test_pendamping_wisma_hadir_di_setiap_halaman_panel(): void
    {
        $this->actingAs($this->admin);

        foreach ([
            '/admin',
            '/admin/keluarga',
            '/admin/keluarga/create',
            '/admin/keluarga/' . $this->keluarga->id,
            '/admin/keluarga/' . $this->keluarga->id . '/edit',
            '/admin/peristiwa',
            '/admin/peristiwa/create',
            '/admin/wilayah',
            '/admin/pengguna',
            '/admin/rekap',
            '/admin/ekspor',
            '/admin/pengaturan',
            '/admin/tentang',
        ] as $alamat) {
            $this->get($alamat)
                ->assertOk()
                ->assertSee('data-wisma-pendamping', false);
        }
    }

    public function test_panduan_hanya_punya_satu_pintu_masuk(): void
    {
        $this->actingAs($this->admin);

        $isi = $this->get('/admin/rekap')->assertOk()->getContent();

        // Satu tombol Panduan di kepala halaman; strip Wisma tidak boleh
        // menambahkan tombol kedua yang membuka dialog yang sama.
        $this->assertSame(1, substr_count($isi, 'class="wisma-hint-trigger"'));
        $this->assertStringNotContainsString('Panduan lengkap', $isi);
    }

    public function test_panduan_langkah_keluarga_mengikuti_bagian_wizard(): void
    {
        $kader = Panduan::langkahKeluarga('KADER');

        $this->assertCount(5, $kader);
        $this->assertSame(
            ['Keluarga', 'Anggota', 'Rumah', 'Pekarangan', 'Peristiwa'],
            array_column($kader, 'judul'),
        );
        $this->assertStringContainsString('sudah terpilih', $kader[0]['isi']);

        $admin = Panduan::langkahKeluarga('ADMIN');
        $this->assertCount(5, $admin);
        $this->assertStringContainsString('Pilih kelompok Dasawisma', $admin[0]['isi']);
    }

    public function test_kader_langsung_mendapat_kelompok_dasawisma_pada_formulir_baru(): void
    {
        $this->actingAs($this->kader);

        Livewire::test(CreateKeluarga::class)
            ->assertSet('data.dasawisma_id', $this->dasawisma->id);

        $this->actingAs($this->admin);

        Livewire::test(CreateKeluarga::class)
            ->assertSet('data.dasawisma_id', null);
    }

    /* ---------------- Masuk memakai nama pengguna ---------------- */

    public function test_masuk_memakai_nama_pengguna(): void
    {
        Livewire::test(Login::class)
            ->fillForm([
                'username' => 'kader.melati',
                'password' => 'rahasia123',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors();

        $this->assertAuthenticatedAs($this->kader);
    }

    /* ---------------- Cakupan dan kewenangan ---------------- */

    public function test_kader_hanya_melihat_keluarga_di_dasawismanya(): void
    {
        $this->actingAs($this->kader);

        Livewire::test(ListKeluargas::class)
            ->assertCanSeeTableRecords([$this->keluarga])
            ->assertCanNotSeeTableRecords([$this->keluargaLain]);
    }

    public function test_admin_melihat_semua_keluarga(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(ListKeluargas::class)
            ->assertCanSeeTableRecords([$this->keluarga, $this->keluargaLain]);
    }

    public function test_pengurus_hanya_melihat_keluarga_di_lingkup_wilayahnya(): void
    {
        $rwLuar = Wilayah::create([
            'induk_id' => Wilayah::where('tingkat', 'DUSUN')->value('id'),
            'tingkat' => 'RW',
            'nama' => '02',
        ]);
        $rtLuar = Wilayah::create(['induk_id' => $rwLuar->id, 'tingkat' => 'RT', 'nama' => '01']);
        $dasawismaLuar = Wilayah::create([
            'induk_id' => $rtLuar->id,
            'tingkat' => 'DASAWISMA',
            'nama' => 'Mawar',
        ]);

        $keluargaLuar = FormKeluarga::buat([
            'dasawisma_id' => $dasawismaLuar->id,
            'nama_kepala' => 'Keluarga di Luar Lingkup',
            'jumlah_kk' => 1,
            'anggota' => [
                ['nama' => 'Kepala Luar', 'jenis_kelamin' => 'L', 'tanggal_lahir' => '1980-01-01'],
            ],
        ]);

        // Pengurus diberi lingkup RT tempat Melati dan Anggrek berada.
        $pengurus = User::create([
            'name' => 'Pengurus RT 01',
            'username' => 'pengurus.rt01',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS',
            'dasawisma_id' => null,
            'wilayah_id' => $this->dasawisma->induk_id,
        ]);

        $this->actingAs($pengurus);

        Livewire::test(ListKeluargas::class)
            ->assertCanSeeTableRecords([$this->keluarga, $this->keluargaLain])
            ->assertCanNotSeeTableRecords([$keluargaLuar]);

        $this->assertTrue(KeluargaResource::canEdit($this->keluarga));
        $this->assertFalse(KeluargaResource::canEdit($keluargaLuar));

        $daftarEkspor = Livewire::test(EksporWorkbook::class)
            ->instance()
            ->getDaftarDasawisma();

        $this->assertTrue($daftarEkspor->contains($this->dasawisma));
        $this->assertFalse($daftarEkspor->contains($dasawismaLuar));
    }

    public function test_admin_dapat_membuat_pengurus_dengan_lingkup_rt(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreatePengguna::class)
            ->fillForm([
                'name' => 'Pengurus Baru',
                'username' => 'pengurus.baru',
                'password' => 'rahasia123',
                'peran' => 'PENGURUS',
                'wilayah_id' => $this->dasawisma->induk_id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $pengurus = User::where('username', 'pengurus.baru')->firstOrFail();
        $this->assertSame('PENGURUS', $pengurus->peran);
        $this->assertSame($this->dasawisma->induk_id, $pengurus->wilayah_id);
        $this->assertNull($pengurus->dasawisma_id);
    }

    public function test_kader_tidak_boleh_mengubah_keluarga_lain(): void
    {
        $this->actingAs($this->kader);

        $this->assertTrue(KeluargaResource::canEdit($this->keluarga));
        $this->assertFalse(KeluargaResource::canEdit($this->keluargaLain));
    }

    /* ---------------- Kelola semua akun ---------------- */

    public function test_admin_melihat_semua_akun(): void
    {
        $pengurus = User::create([
            'name' => 'Pengurus PKK', 'username' => 'pengurus.pkk',
            'email' => null, 'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS', 'dasawisma_id' => null,
        ]);
        $kaderLain = User::create([
            'name' => 'Kader Anggrek', 'username' => 'kader.anggrek',
            'email' => null, 'password' => Hash::make('rahasia123'),
            'peran' => 'KADER', 'dasawisma_id' => $this->dasawismaLain->id,
        ]);
        $adminLain = User::create([
            'name' => 'Admin Kedua', 'username' => 'admin.dua',
            'email' => null, 'password' => Hash::make('rahasia123'),
            'peran' => 'ADMIN', 'dasawisma_id' => null,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListPenggunas::class)
            ->assertCanSeeTableRecords([$this->admin, $this->kader, $pengurus, $kaderLain, $adminLain]);
    }

    public function test_admin_dapat_mengubah_semua_akun_termasuk_admin_lain(): void
    {
        $pengurus = User::create([
            'name' => 'Pengurus PKK', 'username' => 'pengurus.pkk',
            'email' => null, 'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS', 'dasawisma_id' => null,
        ]);
        $adminLain = User::create([
            'name' => 'Admin Kedua', 'username' => 'admin.dua',
            'email' => null, 'password' => Hash::make('rahasia123'),
            'peran' => 'ADMIN', 'dasawisma_id' => null,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(EditPengguna::class, ['record' => $pengurus->id])
            ->fillForm([
                'name' => 'Pengurus Baru',
                'peran' => 'KADER',
                'dasawisma_id' => $this->dasawisma->id,
                'password' => 'sandiBaru123',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $pengurus->refresh();
        $this->assertSame('Pengurus Baru', $pengurus->name);
        $this->assertSame('KADER', $pengurus->peran);
        $this->assertSame($this->dasawisma->id, $pengurus->dasawisma_id);
        $this->assertTrue(Hash::check('sandiBaru123', $pengurus->password));

        // Kata sandi admin lain juga dapat diatur ulang oleh admin utama.
        Livewire::test(EditPengguna::class, ['record' => $adminLain->id])
            ->fillForm(['password' => 'sandiAdminBaru1'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('sandiAdminBaru1', $adminLain->fresh()->password));
    }

    public function test_admin_dapat_menghapus_akun_lain_tetapi_bukan_akun_sendiri(): void
    {
        $pengurus = User::create([
            'name' => 'Pengurus PKK', 'username' => 'pengurus.pkk',
            'email' => null, 'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS', 'dasawisma_id' => null,
        ]);

        $this->actingAs($this->admin);

        $this->assertTrue(PenggunaResource::canDelete($pengurus));
        $this->assertFalse(PenggunaResource::canDelete($this->admin));

        Livewire::test(EditPengguna::class, ['record' => $this->admin->id])
            ->assertActionHidden('delete');

        Livewire::test(EditPengguna::class, ['record' => $pengurus->id])
            ->assertActionVisible('delete')
            ->callAction('delete');

        $this->assertModelMissing($pengurus);
    }

    public function test_hapus_massal_tidak_menghapus_akun_sendiri(): void
    {
        $pengurus = User::create([
            'name' => 'Pengurus PKK', 'username' => 'pengurus.pkk',
            'email' => null, 'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS', 'dasawisma_id' => null,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(ListPenggunas::class)
            ->callTableBulkAction('delete', [$this->admin, $pengurus])
            ->assertNotified();

        $this->assertModelExists($this->admin);
        $this->assertModelMissing($pengurus);
    }

    public function test_admin_terakhir_tidak_dapat_diturunkan_perannya(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EditPengguna::class, ['record' => $this->admin->id])
            ->fillForm([
                'peran' => 'KADER',
                'dasawisma_id' => $this->dasawisma->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['peran']);

        $this->assertSame('ADMIN', $this->admin->fresh()->peran);
    }

    /* ---------------- Simpan formulir berjenjang ---------------- */

    public function test_buat_keluarga_lewat_formulir_panel(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateKeluarga::class)
            ->fillForm([
                'dasawisma_id' => $this->dasawisma->id,
                'no_kk' => '3521091234560099',
                'nama_kepala' => 'Keluarga Uji Panel',
                'jumlah_kk' => 1,
                'alamat' => 'RT 02',
                'anggota' => [
                    [
                        'nama' => 'Anggota Uji Panel',
                        'jenis_kelamin' => 'P',
                        'tanggal_lahir' => '1990-01-01',
                        'status_dalam_keluarga' => 'Istri',
                        'kegiatan' => [
                            'arisan' => ['ikut' => true, 'keterangan' => 'Rutin'],
                        ],
                    ],
                ],
                'hatinya' => [
                    ['kategori' => 'Tanaman Sayur', 'komoditi' => 'Cabai', 'jumlah' => '10 polybag'],
                ],
                'industri' => [
                    ['kategori' => 'Makanan', 'komoditi' => 'Keripik', 'jumlah' => '20 bungkus'],
                ],
                'peristiwa' => [
                    [
                        'jenis' => 'KELAHIRAN',
                        'tanggal' => '2026-01-05',
                        'anggota_indeks' => 0,
                        'nama_bayi' => 'Bayi Uji',
                        'jenis_kelamin_bayi' => 'P',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $keluarga = Keluarga::where('nama_kepala', 'Keluarga Uji Panel')->firstOrFail();

        $this->assertSame($this->dasawisma->id, $keluarga->dasawisma_id);
        $this->assertSame('TERDATA', $keluarga->status_data);
        $this->assertSame(1, $keluarga->anggota()->count());
        $this->assertSame(1, $keluarga->hatinyaPkk()->count());
        $this->assertSame(1, $keluarga->industriRumahTangga()->count());
        $this->assertSame(1, $keluarga->peristiwa()->count());

        $anggota = $keluarga->anggota()->firstOrFail();
        $this->assertSame('Anggota Uji Panel', $anggota->nama);
        $this->assertCount(7, $anggota->kegiatan);
        $this->assertSame(['Arisan'], $anggota->daftarKegiatanIkut());
        $this->assertSame($anggota->id, $keluarga->peristiwa()->firstOrFail()->anggota_id);
    }

    public function test_ubah_keluarga_tidak_menggandakan_data_anak(): void
    {
        $this->actingAs($this->admin);

        $anggotaLama = $this->keluarga->anggota()->firstOrFail();

        Livewire::test(EditKeluarga::class, ['record' => $this->keluarga->id])
            ->fillForm([
                'dasawisma_id' => $this->dasawisma->id,
                'no_kk' => '3521091234560001',
                'nama_kepala' => 'Bambang Sutrisno Diperbarui',
                'jumlah_kk' => 2,
                'alamat' => 'RT 01 RW 01',
                'anggota' => [
                    [
                        'nama' => 'Bambang Sutrisno Diperbarui',
                        'jenis_kelamin' => 'L',
                        'tanggal_lahir' => '1985-05-10',
                        'status_dalam_keluarga' => 'Kepala Keluarga',
                        'kegiatan' => [
                            'arisan' => ['ikut' => true, 'keterangan' => 'Rutin tiap bulan'],
                        ],
                    ],
                ],
                'hatinya' => [
                    ['kategori' => 'Tanaman Sayur', 'komoditi' => 'Cabai', 'jumlah' => '15 polybag'],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $keluarga = $this->keluarga->fresh();

        $this->assertSame('Bambang Sutrisno Diperbarui', $keluarga->nama_kepala);
        $this->assertSame(2, $keluarga->jumlah_kk);
        $this->assertSame(1, $keluarga->anggota()->count());
        $this->assertSame(1, $keluarga->hatinyaPkk()->count());
        $this->assertSame('15 polybag', $keluarga->hatinyaPkk()->firstOrFail()->jumlah);

        // Anggota ditulis ulang, jadi baris lama tidak boleh tersisa.
        $this->assertDatabaseMissing('anggota', ['id' => $anggotaLama->id]);
        $this->assertSame(7, KegiatanAnggota::whereIn('anggota_id', $keluarga->anggota()->pluck('id'))->count());
    }

    public function test_formulir_isian_lama_tampil_utuh(): void
    {
        $this->actingAs($this->admin);

        $isi = FormKeluarga::isi($this->keluarga);
        $anggota = $this->keluarga->anggota()->firstOrFail();

        $this->assertArrayHasKey($anggota->id, $isi['anggota']);
        $this->assertTrue($isi['anggota'][$anggota->id]['kegiatan']['arisan']['ikut']);
        $this->assertSame('Tanaman Sayur', $isi['hatinya'][0]['kategori']);
    }

    /* ---------------- Batasan integritas data ---------------- */

    public function test_nomor_kk_ganda_ditolak_tanpa_menyisakan_keluarga_baru(): void
    {
        $jumlahAwal = Keluarga::count();

        try {
            FormKeluarga::buat([
                'dasawisma_id' => $this->dasawisma->id,
                'no_kk' => '3521091234560001',
                'nama_kepala' => 'Keluarga Kembar',
                'jumlah_kk' => 1,
                'anggota' => [
                    ['nama' => 'Anggota Kembar', 'jenis_kelamin' => 'L'],
                ],
            ]);
            $this->fail('Nomor KK ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('data.no_kk', $e->errors());
        }

        $this->assertSame($jumlahAwal, Keluarga::count());
        $this->assertDatabaseMissing('keluarga', ['nama_kepala' => 'Keluarga Kembar']);
    }

    public function test_nik_ganda_membatalkan_seluruh_penyimpanan_keluarga(): void
    {
        FormKeluarga::buat([
            'dasawisma_id' => $this->dasawisma->id,
            'no_kk' => '3521091234560010',
            'nama_kepala' => 'Keluarga Pertama',
            'jumlah_kk' => 1,
            'anggota' => [
                [
                    'nama' => 'Anggota Pertama',
                    'nik' => '3521091234569999',
                    'jenis_kelamin' => 'L',
                ],
            ],
        ]);

        $jumlahAwal = Keluarga::count();

        try {
            FormKeluarga::buat([
                'dasawisma_id' => $this->dasawisma->id,
                'no_kk' => '3521091234560011',
                'nama_kepala' => 'Keluarga Kedua',
                'jumlah_kk' => 1,
                'anggota' => [
                    [
                        'nama' => 'Anggota Kedua',
                        'nik' => '3521091234569999',
                        'jenis_kelamin' => 'P',
                    ],
                ],
            ]);
            $this->fail('NIK ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('data.anggota', $e->errors());
        }

        // Transaksi harus mengembalikan keluarga, anggota, dan riwayat.
        $this->assertSame($jumlahAwal, Keluarga::count());
        $this->assertDatabaseMissing('keluarga', ['no_kk' => '3521091234560011']);
        $this->assertSame(1, Anggota::where('nik', '3521091234569999')->count());
    }

    public function test_desa_kedua_tidak_dapat_dibuat_dari_panel(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateWilayah::class)
            ->fillForm([
                'tingkat' => 'DESA',
                'nama' => 'Desa Lain',
            ])
            ->call('create')
            ->assertHasFormErrors(['tingkat']);

        $this->assertSame(1, Wilayah::where('tingkat', 'DESA')->count());
        $this->assertDatabaseMissing('wilayah', ['nama' => 'Desa Lain']);
    }

    /* ---------------- Arsip dan ekspor ---------------- */

    public function test_pengurus_dapat_mengarsipkan_keluarga(): void
    {
        $pengurus = User::create([
            'name' => 'Pengurus Desa',
            'username' => 'pengurus',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS',
            'dasawisma_id' => null,
        ]);

        $this->actingAs($pengurus);

        Livewire::test(ViewKeluarga::class, ['record' => $this->keluarga->id])
            ->callAction('arsipkan');

        $this->assertSame('ARSIP', $this->keluarga->fresh()->status_data);
    }

    public function test_pengurus_dapat_mengembalikan_keluarga_dari_arsip(): void
    {
        $pengurus = User::create([
            'name' => 'Pengurus Desa',
            'username' => 'pengurus',
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'PENGURUS',
            'dasawisma_id' => null,
        ]);

        $this->keluarga->update(['status_data' => 'ARSIP']);
        $this->actingAs($pengurus);

        Livewire::test(ViewKeluarga::class, ['record' => $this->keluarga->id])
            ->callAction('kembalikan');

        $this->assertSame('TERDATA', $this->keluarga->fresh()->status_data);
    }

    public function test_aksi_ekspor_mengunduh_workbook(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(EksporWorkbook::class)
            ->callAction('unduh', data: [
                'wilayah_id' => $this->dasawisma->id,
                'tanggal' => now()->toDateString(),
            ])
            ->assertNotified()
            ->assertFileDownloaded('workbook-dasawisma-melati-' . now()->format('Y-m-d') . '.xlsx');
    }

    /* ---------------- Halaman lain tetap terbuka ---------------- */

    public function test_rekap_admin_menampilkan_jenjang_dusun(): void
    {
        $this->actingAs($this->admin);

        $this->get('/admin/rekap')
            ->assertOk()
            ->assertSee('Dusun Krajan')
            ->assertSee('Jumlah seluruh cakupan')
            ->assertSee('Rekap data dan kegiatan warga');
    }

    public function test_rekap_kader_menampilkan_keluarga_di_dasawismanya(): void
    {
        $this->actingAs($this->kader);

        $this->get('/admin/rekap')
            ->assertOk()
            ->assertSee('Bambang Sutrisno')
            ->assertDontSee('Slamet Widodo')
            ->assertSee('Rekap ibu hamil, kelahiran, dan kematian');
    }

    public function test_halaman_rekap_dan_pengaturan_tampil(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(RekapDasawisma::class)->assertOk();
        Livewire::test(PengaturanDasawisma::class)->assertOk();
        Livewire::test(ListPeristiwas::class)->assertOk();
        Livewire::test(ListWilayahs::class)->assertOk();
        Livewire::test(ListPenggunas::class)->assertOk();
    }

    /* ---------------- Kewenangan dan kunci periode ---------------- */

    public function test_kader_tidak_dapat_membaca_rekap_dasawisma_lain_lewat_properti(): void
    {
        $this->actingAs($this->kader);

        Livewire::test(RekapDasawisma::class)
            ->set('tingkat', 'DESA')
            ->set('wilayahId', $this->dasawismaLain->id)
            ->assertSet('tingkat', 'DASAWISMA')
            ->assertSet('wilayahId', $this->dasawisma->id)
            ->assertSee('Bambang Sutrisno')
            ->assertDontSee('Slamet Widodo');
    }

    public function test_peristiwa_dalam_periode_terkunci_tidak_dapat_ditambah(): void
    {
        Periode::create([
            'nama' => 'Januari 2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-01-31',
            'terkunci' => true,
        ]);

        $this->actingAs($this->admin);

        Livewire::test(CreatePeristiwa::class)
            ->fillForm([
                'keluarga_id' => $this->keluarga->id,
                'jenis' => 'HAMIL',
                'tanggal' => '2026-01-15',
            ])
            ->call('create')
            ->assertHasFormErrors(['tanggal']);

        $this->assertDatabaseCount('peristiwa', 0);
    }

    public function test_perubahan_keluarga_oleh_pengguna_lain_tidak_ditimpa(): void
    {
        $this->actingAs($this->admin);

        $uji = Livewire::test(EditKeluarga::class, ['record' => $this->keluarga->id])
            ->fillForm(['nama_kepala' => 'Nama Dari Formulir Lama']);

        // Seolah pengguna lain menyimpan perubahan setelah formulir dibuka.
        Keluarga::query()->whereKey($this->keluarga->id)->update([
            'updated_at' => now()->addMinute(),
        ]);

        $uji->call('save')->assertHasFormErrors(['nama_kepala']);

        $this->assertSame('Bambang Sutrisno', $this->keluarga->fresh()->nama_kepala);
    }
}
