@extends('layouts.galat', ['kode' => 429, 'judul' => 'Terlalu banyak percobaan'])

@section('isi')
  <p>
    Permintaan dari perangkat ini terlalu sering dalam waktu singkat, jadi
    server menahan sementara untuk menjaga data tetap aman.
  </p>
  <p>
    Tunggu sekitar satu menit, lalu coba lagi. Bila sering terjadi, hubungi
    Admin Desa.
  </p>
@endsection

@section('aksi')
  <button type="button" class="tombol tombol-utama" onclick="location.reload()">
    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
      <path d="M15.625 6.875A6.25 6.25 0 1 0 16.25 10" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M16.25 3.75v3.75h-3.75" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    Coba lagi
  </button>
  <a class="tombol tombol-kedua" href="{{ url('/admin') }}">Kembali ke Beranda</a>
@endsection
