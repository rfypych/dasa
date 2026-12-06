<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * UI lama sudah dipensiunkan dan seluruh aplikasi memakai panel di /admin.
 * Uji ini menjaga agar halaman galat tetap tampil dalam bahasa Indonesia.
 */
class TampilanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_galat_tampil_dengan_bahasa_indonesia(): void
    {
        $this->get('/alamat-yang-tidak-ada')->assertNotFound()->assertSee('tidak ditemukan');

        $kader = User::create([
            'name' => 'Kader Galat',
            'username' => 'kader.galat',
            'password' => bcrypt('rahasia123'),
            'peran' => 'KADER',
        ]);

        $this->actingAs($kader)->get('/admin/pengguna')->assertForbidden()->assertSee('tidak dapat dibuka');
    }
}
