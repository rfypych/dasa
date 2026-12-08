<?php

namespace Tests\Feature;

use App\Filament\Pages\CadanganData;
use App\Filament\Pages\PengaturanDasawisma;
use App\Models\Pengaturan;
use App\Models\User;
use App\Services\CadanganDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Penjadwal memakai format cadangan yang sama dengan unduhan manual, supaya
 * berkas otomatis pun dapat dipulihkan lewat halaman Cadangan.
 */
class CadanganOtomatisTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $folderUji = [];

    protected function tearDown(): void
    {
        foreach ($this->folderUji as $folder) {
            File::deleteDirectory($folder);
        }

        parent::tearDown();
    }

    public function test_perintah_membuat_cadangan_yang_dapat_dipulihkan(): void
    {
        Pengaturan::create(['kunci' => 'nama_desa', 'nilai' => 'Grudo']);
        $folder = $this->folderSementara();

        $this->artisan('dasawisma:cadangan', ['--path' => $folder])
            ->assertSuccessful();

        $berkas = glob($folder.'/dasa-cadangan-*.sql') ?: [];
        $this->assertCount(1, $berkas);

        $isi = File::get($berkas[0]);
        $this->assertStringStartsWith('-- Cadangan data DASA', $isi);
        $this->assertStringContainsString('INSERT INTO `pengaturan`', $isi);

        Pengaturan::query()->delete();
        $this->assertSame(0, Pengaturan::count());

        app(CadanganDataService::class)->pulihkan($isi);

        $this->assertSame('Grudo', Pengaturan::where('kunci', 'nama_desa')->value('nilai'));
    }

    public function test_perintah_menghapus_cadangan_lebih_tua_dari_batas(): void
    {
        $folder = $this->folderSementara();

        $lama = $folder.'/dasa-cadangan-2025-01-01-000000.sql';
        File::put($lama, '-- lama');
        touch($lama, now()->subDays(30)->getTimestamp());

        $this->artisan('dasawisma:cadangan', ['--path' => $folder, '--keep' => 14])
            ->assertSuccessful();

        $this->assertFalse(File::exists($lama));

        $baru = glob($folder.'/dasa-cadangan-*.sql') ?: [];
        $this->assertCount(1, $baru);
        $this->assertNotSame($lama, $baru[0]);
    }

    public function test_folder_cadangan_mengikuti_konfigurasi(): void
    {
        $folder = $this->folderSementara();
        config(['dasawisma.folder_cadangan' => $folder]);

        $berkas = app(CadanganDataService::class)->simpanKe();

        $this->assertSame($folder, dirname($berkas));
        $this->assertFileExists($berkas);
        $this->assertSame([$berkas], app(CadanganDataService::class)->daftarBerkas());
    }

    private function folderSementara(): string
    {
        $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dasa-uji-'.uniqid();
        File::ensureDirectoryExists($folder);
        $this->folderUji[] = $folder;

        return $folder;
    }

    public function test_halaman_menampilkan_dan_mengunduh_cadangan_otomatis(): void
    {
        $folder = $this->folderSementara();
        config(['dasawisma.folder_cadangan' => $folder]);

        $this->artisan('dasawisma:cadangan', ['--path' => $folder])->assertSuccessful();
        $nama = basename((glob($folder.'/dasa-cadangan-*.sql') ?: [])[0]);

        $this->actingAs($this->pengguna())
            ->get('/admin/cadangan')
            ->assertOk()
            ->assertSee('Cadangan otomatis')
            ->assertSee($nama);

        $komponen = Livewire::test(CadanganData::class)
            ->call('unduhBerkasOtomatis', $nama)
            ->assertFileDownloaded();

        $isi = base64_decode((string) data_get($komponen->effects, 'download.content'));

        $this->assertStringContainsString('-- Cadangan data DASA', $isi);
    }

    public function test_halaman_menolak_nama_berkas_di_luar_folder_cadangan(): void
    {
        config(['dasawisma.folder_cadangan' => $this->folderSementara()]);
        $this->actingAs($this->pengguna());

        $komponen = Livewire::test(CadanganData::class)
            ->call('unduhBerkasOtomatis', '../.env')
            ->assertNotified();

        $this->assertArrayNotHasKey('download', $komponen->effects ?? []);
    }

    public function test_pengaturan_mengunduh_cadangan_terbaru(): void
    {
        $folder = $this->folderSementara();
        config(['dasawisma.folder_cadangan' => $folder]);

        $this->artisan('dasawisma:cadangan', ['--path' => $folder])->assertSuccessful();
        $this->actingAs($this->pengguna());

        $komponen = Livewire::test(PengaturanDasawisma::class)
            ->callAction('cadangan')
            ->assertFileDownloaded();

        $isi = base64_decode((string) data_get($komponen->effects, 'download.content'));

        $this->assertStringContainsString('-- Cadangan data DASA', $isi);
    }

    private function pengguna(): User
    {
        return User::create([
            'name' => 'Uji Admin',
            'username' => 'admin-'.uniqid(),
            'email' => null,
            'password' => Hash::make('rahasia123'),
            'peran' => 'ADMIN',
            'dasawisma_id' => null,
        ]);
    }
}
