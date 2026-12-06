@extends('layouts.app')

@section('isi')
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <h1 class="mb-3">Arsipkan Keluarga {{ $keluarga->nama_kepala }}</h1>

      <div class="alert alert-warning" role="alert">
        <x-ikon nama="peringatan" />
        <div>
          <strong>Periksa dulu sebelum mengarsipkan.</strong>
          Tindakan ini mengubah perhitungan rekap dan workbook Excel.
        </div>
      </div>

      <div class="kartu">
        <p>
          Keluarga ini memiliki <strong>{{ $keluarga->anggota->count() }} anggota</strong> terdata pada kelompok
          <strong>{{ $keluarga->dasawisma?->namaLengkap() ?? 'yang belum ditentukan' }}</strong>.
        </p>

        <h2 class="h4">Bila diarsipkan</h2>
        <ul>
          <li>Keluarga ini <strong>tidak lagi dihitung</strong> dalam rekap dan workbook Excel.</li>
          <li>Datanya <strong>tidak dihapus</strong> dan tetap tersimpan.</li>
          <li>Pengurus atau Admin dapat mengembalikannya kapan saja dari halaman rincian keluarga.</li>
        </ul>

        <h2 class="h4">Kapan sebaiknya diarsipkan</h2>
        <p class="mb-4">
          Arsipkanlah keluarga yang sudah pindah dari desa atau sudah tidak menjadi warga kelompok ini.
          Bila hanya ada data yang salah, gunakan tombol <strong>Ubah Data</strong>, bukan arsip.
        </p>

        <div class="d-flex flex-wrap gap-2">
          <form method="POST" action="{{ route('keluarga.arsipkan', $keluarga) }}" class="m-0">
            @csrf
            <button type="submit" class="btn btn-danger">
              <x-ikon nama="paket" />
              Ya, Arsipkan Keluarga Ini
            </button>
          </form>
          <a class="btn btn-outline-dark" href="{{ route('keluarga.show', $keluarga) }}">
            <x-ikon nama="kembali" />
            Tidak, Kembali
          </a>
        </div>
      </div>
    </div>
  </div>
@endsection
