<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Halaman status (galat dan luring) harus memakai bahasa visual panel DASA:
 * lembar gaya yang sama, tanpa Bootstrap atau tema lama, dan tetap terbaca
 * ketika basis data atau sesi tidak tersedia.
 */
class HalamanStatusTest extends TestCase
{
    /** @return array<int, string> */
    private function tampilanGalat(): array
    {
        return ['errors.403', 'errors.404', 'errors.419', 'errors.429', 'errors.500', 'errors.503'];
    }

    public function test_semua_halaman_galat_memakai_lembar_gaya_dasa(): void
    {
        foreach ($this->tampilanGalat() as $tampilan) {
            $isi = view($tampilan)->render();

            $this->assertStringContainsString('css/dasa-status.css', $isi, $tampilan);
            $this->assertStringContainsString('Pendataan Dasawisma', $isi, $tampilan);
            $this->assertStringContainsString('Kembali ke Beranda', $isi, $tampilan);
            $this->assertStringNotContainsString('bootstrap', $isi, $tampilan);
            $this->assertStringNotContainsString('tema-lansia', $isi, $tampilan);
        }
    }

    public function test_alamat_tidak_dikenal_menampilkan_404_bergaya_dasa(): void
    {
        $this->get('/alamat-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('dasa-status.css', false)
            ->assertSee('Halaman atau data tidak ditemukan')
            ->assertSee('Pendataan Dasawisma')
            ->assertDontSee('bootstrap', false);
    }

    public function test_halaman_luring_dan_service_worker_memakai_lembar_gaya_yang_sama(): void
    {
        $luring = file_get_contents(public_path('offline.html'));

        $this->assertStringContainsString('/css/dasa-status.css', $luring);
        $this->assertStringContainsString('/images/dasa-ikon.svg', $luring);
        $this->assertStringContainsString('Coba lagi', $luring);
        $this->assertStringContainsString('cobaLagi', $luring);

        $pekerja = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("'/css/dasa-status.css'", $pekerja);
        $this->assertStringContainsString('dasa-static-v4', $pekerja);
    }

    public function test_lembar_gaya_status_hanya_berisi_token_dan_tata_letak(): void
    {
        $gaya = file_get_contents(public_path('css/dasa-status.css'));

        // Tanpa ketergantungan luar: huruf lokal, tanpa CDN atau impor.
        $this->assertStringContainsString('/fonts/atkinson-hyperlegible-700.woff2', $gaya);
        $this->assertStringNotContainsString('@import', $gaya);
        $this->assertStringNotContainsString('http://', $gaya);
        $this->assertStringNotContainsString('https://', $gaya);
        $this->assertStringContainsString('prefers-reduced-motion', $gaya);
        $this->assertStringContainsString('min-height: 2.75rem', $gaya);
    }
}
