@php
    $tersimpan = \App\Models\Pengaturan::ambil('kontak_admin');
    $kontak = trim((string) ($tersimpan !== null && $tersimpan !== '' ? $tersimpan : '085735089098'));
    // Nomor telepon dirapikan ke tautan tel:; surel memakai mailto:.
    $angka = preg_replace('/[^0-9+]/', '', $kontak);
    $bisaDitelepon = $angka !== '' && strlen((string) preg_replace('/\D/', '', $angka)) >= 8;
    $surel = filter_var($kontak, FILTER_VALIDATE_EMAIL);
@endphp

<p class="masuk-kaki">
    Lupa kata sandi?
    @if ($bisaDitelepon)
        <a class="masuk-kaki-kontak" href="tel:{{ $angka }}" title="{{ $kontak }}">Hubungi admin desa</a>
    @elseif ($surel)
        <a class="masuk-kaki-kontak" href="mailto:{{ $surel }}" title="{{ $kontak }}">Hubungi admin desa</a>
    @elseif (filled($kontak))
        <span class="masuk-kaki-kontak">{{ $kontak }}</span>
    @else
        <strong>Hubungi admin desa.</strong>
    @endif
</p>
