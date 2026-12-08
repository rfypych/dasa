@extends('layouts.galat', ['kode' => 503, 'judul' => 'Aplikasi sedang diperbaiki'])

@section('isi')
  <p>
    Aplikasi sedang dalam perawatan, misalnya ketika data dicadangkan atau
    ketika ada pembaruan. Selama perawatan, aplikasi tidak dapat dipakai
    untuk sementara waktu.
  </p>
  <p>
    Silakan coba lagi beberapa menit kemudian. Data yang sudah tersimpan
    sebelumnya tetap aman.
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
