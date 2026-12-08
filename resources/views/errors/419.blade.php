@extends('layouts.galat', ['kode' => 419, 'judul' => 'Halaman sudah terlalu lama dibiarkan'])

@section('isi')
  <p>
    Halaman ini dibuka terlalu lama sehingga masa berlakunya berakhir. Hal ini
    biasa terjadi bila halaman didiamkan cukup lama sebelum tombol simpan
    ditekan.
  </p>
  <p>
    Kembali ke halaman sebelumnya, periksa kembali isian Anda, lalu tekan
    tombol simpan sekali lagi. Isian yang sempat tersimpan sebagai draf akan
    dimuat kembali pada formulir keluarga.
  </p>
@endsection

@section('aksi')
  <a class="tombol tombol-utama" href="{{ url('/admin/login') }}">
    <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
      <path d="M8.125 3.75h6.25a.625.625 0 0 1 .625.625v11.25a.625.625 0 0 1-.625.625h-6.25" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
      <path d="M11.25 10H3.75M6.875 6.875 3.75 10l3.125 3.125" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    Masuk lagi
  </a>
  <a class="tombol tombol-kedua" href="{{ url('/admin') }}">Kembali ke Beranda</a>
@endsection
