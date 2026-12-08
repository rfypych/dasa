@php
    $peran = auth()->user()?->peran ?? 'KADER';
    $rute = \App\Support\Panduan::rutePanel();
    $panduan = \App\Support\Panduan::untuk($rute, $peran);
@endphp

@if ($panduan)
    {{-- Pendamping Wisma: satu baris ringkas di atas isi halaman. Teksnya
         mengikuti halaman dan langkah formulir yang sedang dibuka, jadi Wisma
         selalu hadir tanpa tombol mengambang yang menutupi aksi simpan. --}}
    <div class="wisma-pendamping" data-wisma-pendamping data-rute="{{ $rute }}">
        <span class="wisma-pendamping-wajah" aria-hidden="true">
            <x-wisma ukuran="30" keadaan="idle" />
        </span>

        <div class="wisma-pendamping-teks" aria-live="polite">
            <p class="wisma-pendamping-judul" data-wisma-pendamping-judul>{{ $panduan['judul'] }}</p>
            <p class="wisma-pendamping-isi" data-wisma-pendamping-isi>{{ $panduan['butir'][0] ?? '' }}</p>
            <p class="wisma-pendamping-luring" data-wisma-pendamping-luring hidden>
                Koneksi terputus. Isian yang tampil tetap aman di layar ini, tetapi belum dapat disimpan
                sampai koneksi kembali.
            </p>
        </div>

        <button type="button" class="wisma-pendamping-panduan" data-wisma-pendamping-panduan>
            Panduan lengkap
        </button>
    </div>
@endif
