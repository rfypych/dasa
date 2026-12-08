@extends('layouts.galat', ['kode' => 500, 'judul' => 'Aplikasi mengalami gangguan'])

@section('isi')
  <p>
    Terjadi kesalahan di dalam aplikasi sehingga halaman ini tidak dapat
    ditampilkan. Data yang sudah tersimpan sebelumnya tidak hilang.
  </p>
  <p>
    Coba buka kembali halamannya beberapa saat lagi. Bila gangguan tetap
    terjadi, hubungi Admin Desa dan sampaikan kegiatan apa yang sedang
    dikerjakan saat gangguan muncul.
  </p>
@endsection

@section('aksi')
  <button type="button" class="tombol tombol-utama" onclick="location.reload()">
    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
      <path d="M15.625 6.875A6.25 6.25 0 1 0 16.25 10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M16.25 3.75v3.75h-3.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    Muat ulang halaman
  </button>
  <a class="tombol tombol-kedua" href="{{ url('/admin') }}">Kembali ke Beranda</a>
@endsection
