@php
    $kontak = trim((string) \App\Models\Pengaturan::ambil('kontak_admin', ''));
    // Nomor telepon dirapikan agar dapat ditekan langsung; teks lain
    // (mis. alamat surel) ditampilkan apa adanya tanpa tautan.
    $angka = preg_replace('/[^0-9+]/', '', $kontak);
    $bisaDitelepon = $angka !== '' && strlen((string) preg_replace('/\D/', '', $angka)) >= 8;
@endphp

<p class="masuk-kaki">
    @if (filled($kontak))
        <span class="masuk-kaki-label">Bantuan akun:</span>
        @if ($bisaDitelepon)
            <a class="masuk-kaki-kontak" href="tel:{{ $angka }}">{{ $kontak }}</a>
        @else
            <strong>{{ $kontak }}</strong>
        @endif
    @else
        Lupa kata sandi? <strong>Hubungi admin desa.</strong>
    @endif
</p>
