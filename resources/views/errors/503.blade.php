@extends('layouts.galat', ['kode' => 503, 'judul' => 'Aplikasi sedang diperbaiki'])

@section('isi')
  <p>
    Aplikasi sedang dalam perawatan, misalnya ketika data dicadangkan atau
    ketika ada pembaruan. Selama perawatan, aplikasi tidak dapat dipakai
    untuk sementara waktu.
  </p>
  <p class="mb-0">
    Silakan coba lagi beberapa menit kemudian. Data yang sudah tersimpan
    sebelumnya tetap aman.
  </p>
@endsection
