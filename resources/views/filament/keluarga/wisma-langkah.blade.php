@props([
    'nomor' => 1,
    'total' => 5,
    'judul' => '',
    'isi' => '',
])

{{-- Pengingat Wisma di dalam langkah formulir. Ditulis di dalam Step agar
     selalu ikut tampil saat langkah itu dibuka, termasuk setelah berpindah
     langkah tanpa memuat ulang halaman. --}}
<div class="wisma-langkah">
    <span class="wisma-langkah-wajah" aria-hidden="true">
        <x-wisma ukuran="28" keadaan="hint" />
    </span>

    <div class="wisma-langkah-teks">
        <p class="wisma-langkah-judul">
            Langkah {{ $nomor }} dari {{ $total }} &middot; {{ $judul }}
        </p>
        <p class="wisma-langkah-isi">{{ $isi }}</p>
        <p class="wisma-langkah-luring" data-wisma-pendamping-luring hidden>
            Koneksi terputus. Isian yang tampil tetap aman di layar ini, tetapi belum dapat disimpan
            sampai koneksi kembali.
        </p>
    </div>
</div>
