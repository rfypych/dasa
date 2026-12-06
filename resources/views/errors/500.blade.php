@extends('layouts.galat', ['kode' => 500, 'judul' => 'Aplikasi mengalami gangguan'])

@section('isi')
  <p>
    Terjadi kesalahan di dalam aplikasi sehingga halaman ini tidak dapat
    ditampilkan. Data yang sudah tersimpan sebelumnya tidak hilang.
  </p>
  <p class="mb-0">
    Coba buka kembali halamannya beberapa saat lagi. Bila gangguan tetap
    terjadi, hubungi Admin Desa dan sampaikan kegiatan apa yang sedang
    dikerjakan saat gangguan muncul.
  </p>
@endsection
