@extends('layouts.galat', ['kode' => 403, 'judul' => 'Halaman ini tidak dapat dibuka'])

@section('isi')
  <p>
    Akun Anda tidak memiliki izin untuk membuka halaman ini. Halaman ini hanya
    dapat dibuka oleh pengurus atau Admin Desa.
  </p>
  <p>
    Bila Anda yakin seharusnya boleh membuka halaman ini, minta Admin Desa
    menyesuaikan peran akun Anda.
  </p>
@endsection
