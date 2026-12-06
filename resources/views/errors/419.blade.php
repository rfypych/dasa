@extends('layouts.galat', ['kode' => 419, 'judul' => 'Halaman sudah terlalu lama dibiarkan'])

@section('isi')
  <p>
    Halaman ini dibuka terlalu lama sehingga masa berlakunya berakhir. Hal ini
    biasa terjadi bila halaman didiamkan cukup lama sebelum tombol simpan
    ditekan.
  </p>
  <p class="mb-0">
    Kembali ke halaman sebelumnya, periksa kembali isian Anda, lalu tekan
    tombol simpan sekali lagi. Isian yang sempat tersimpan sebagai draf akan
    dimuat kembali pada formulir keluarga.
  </p>
@endsection
