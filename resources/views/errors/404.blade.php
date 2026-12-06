@extends('layouts.galat', ['kode' => 404, 'judul' => 'Halaman atau data tidak ditemukan'])

@section('isi')
  <p>
    Alamat halaman yang Anda buka tidak ada, atau data yang Anda cari sudah
    tidak tersedia. Data yang dihapus tidak dapat dibuka kembali.
  </p>
  <p class="mb-0">
    Periksa kembali ejaan alamatnya, atau kembali ke beranda lalu buka halaman
    yang dituju dari daftar menu.
  </p>
@endsection
