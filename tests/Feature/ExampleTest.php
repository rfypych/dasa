<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_halaman_akar_mengarah_ke_panel(): void
    {
        // Hanya ada satu antarmuka: panel Filament di /admin.
        $this->get('/')->assertRedirect('/admin');
    }
}
