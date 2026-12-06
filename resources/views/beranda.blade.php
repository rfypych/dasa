@extends('layouts.app')

@php
  $pengguna = auth()->user();
  $adalahKader = $pengguna->adalahKader();
@endphp

@section('isi')
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <h1 class="mb-1">Beranda</h1>
      <p class="teks-redup mb-0">
        Selamat datang, <strong>{{ $pengguna->name }}</strong>.
        @if ($adalahKader && $pengguna->dasawisma)
          Kelompok Dasawisma Anda: <strong>{{ $pengguna->dasawisma->namaLengkap() }}</strong>.
        @elseif ($adalahKader)
          Kelompok Dasawisma Anda belum ditentukan. Minta Admin Desa mengaturnya.
        @endif
      </p>
    </div>

    @unless ($adalahKader)
      <a class="btn btn-utama" href="{{ route('ekspor.index') }}">
        <x-ikon nama="unduh" />
        Unduh Workbook Excel
      </a>
    @endunless
  </div>

  <div class="kartu panel-angka mb-4">
    <div class="row g-3">
    @if ($adalahKader)
      <div class="col-md-4">
        <x-kartu-angka label="Keluarga terdata" :nilai="$jumlahKeluarga" ikon="keluarga" satuan="keluarga" :tautan="route('keluarga.index')" />
      </div>
      <div class="col-md-4">
        <x-kartu-angka label="Ibu hamil saat ini" :nilai="$ringkasan['ibu_hamil'] ?? 0" ikon="ibu-hamil" satuan="orang" nada="peringatan" />
      </div>
      <div class="col-md-4">
        <x-kartu-angka label="Ibu menyusui saat ini" :nilai="$ringkasan['ibu_menyusui'] ?? 0" ikon="bayi" satuan="orang" />
      </div>
    @else
      <div class="col-md-6 col-xl-3">
        <x-kartu-angka label="Kelompok Dasawisma" :nilai="$jumlahDasawisma" ikon="wilayah" satuan="kelompok" />
      </div>
      <div class="col-md-6 col-xl-3">
        <x-kartu-angka label="Keluarga terdata" :nilai="$jumlahKeluarga" ikon="keluarga" satuan="keluarga" :tautan="route('keluarga.index')" />
      </div>
      <div class="col-md-6 col-xl-3">
        <x-kartu-angka label="Ibu hamil saat ini" :nilai="$ringkasan['ibu_hamil'] ?? 0" ikon="ibu-hamil" satuan="orang" nada="peringatan" />
      </div>
      <div class="col-md-6 col-xl-3">
        <x-kartu-angka label="Balita saat ini" :nilai="$ringkasan['balita'] ?? 0" ikon="bayi" satuan="anak" />
      </div>
    @endif
    </div>
  </div>

  <section class="kartu mb-4">
    <h2 class="h3 mb-3">Langkah berikutnya</h2>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-utama" href="{{ route('keluarga.create') }}">
        <x-ikon nama="tambah-orang" />
        Tambah Keluarga Baru
      </a>
      <a class="btn btn-outline-dark" href="{{ route('keluarga.index') }}">
        <x-ikon nama="keluarga" />
        {{ $adalahKader ? 'Lihat Keluarga Saya' : 'Lihat Semua Keluarga' }}
      </a>
      <a class="btn btn-outline-dark" href="{{ route('peristiwa.index') }}">
        <x-ikon nama="kalender" />
        Catat Peristiwa
      </a>
      <a class="btn btn-outline-dark" href="{{ route('rekap.index') }}">
        <x-ikon nama="rekap" />
        Lihat Rekap
      </a>
    </div>
    <p class="form-text mt-3 mb-0">
      Seluruh isian keluarga diketik satu kali pada satu formulir, lalu dipakai untuk semua sheet workbook resmi.
    </p>
  </section>

  <section class="kartu">
    <div class="bagian-kepala">
      <h2 class="h3">Peristiwa terakhir</h2>
      <a href="{{ route('peristiwa.index') }}">Lihat semua peristiwa</a>
    </div>

    @if ($peristiwaTerakhir->isEmpty())
      <x-keadaan-kosong ikon="kalender">
        <p class="teks-tebal mb-1">Belum ada peristiwa yang dicatat.</p>
        <p class="mb-0">Peristiwa kehamilan, kelahiran, dan kematian dicatat dari halaman Catat Peristiwa.</p>
      </x-keadaan-kosong>
    @else
      <div class="tabel-gulir">
        <table class="table table-bordered align-middle">
          <caption class="visually-hidden">Delapan peristiwa terakhir yang dicatat</caption>
          <thead>
            <tr>
              <th scope="col">Tanggal</th>
              <th scope="col">Peristiwa</th>
              <th scope="col">Keluarga</th>
              <th scope="col">Nama</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($peristiwaTerakhir as $p)
              <tr>
                <td class="angka">{{ $p->tanggal->format('d-m-Y') }}</td>
                <td>{{ \App\Models\Peristiwa::JENIS[$p->jenis] ?? $p->jenis }}</td>
                <td>
                  <a href="{{ route('keluarga.show', $p->keluarga) }}">{{ $p->keluarga->nama_kepala }}</a>
                </td>
                <td>{{ $p->anggota?->nama ?? $p->nama_bayi ?? $p->nama_meninggal ?? '-' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
@endsection
