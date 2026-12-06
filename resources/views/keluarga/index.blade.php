@extends('layouts.app')

@section('isi')
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <h1 class="mb-1">{{ auth()->user()->adalahKader() ? 'Keluarga Saya' : 'Semua Keluarga' }}</h1>
      <p class="teks-redup mb-0">Daftar keluarga yang sudah didata beserta jumlah anggotanya.</p>
    </div>
    <a class="btn btn-utama" href="{{ route('keluarga.create') }}">
      <x-ikon nama="tambah-orang" />
      Tambah Keluarga
    </a>
  </div>

  <form method="GET" action="{{ route('keluarga.index') }}" class="kartu mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-5">
        <label class="form-label" for="cari">Cari nama kepala keluarga atau nomor KK</label>
        <input class="form-control" id="cari" name="cari" type="search" value="{{ $cari }}"
               autocomplete="off" placeholder="Contoh: Sutrisno">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="dasawisma_id">Kelompok Dasawisma</label>
        <select class="form-select" id="dasawisma_id" name="dasawisma_id">
          <option value="">Semua kelompok</option>
          @foreach ($daftarDasawisma as $d)
            <option value="{{ $d->id }}" @selected((string) $dasawismaDipilih === (string) $d->id)>{{ $d->namaLengkap() }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-utama w-100">
          <x-ikon nama="cari" />
          Cari
        </button>
      </div>
    </div>
  </form>

  @if ($keluarga->isEmpty())
    <x-keadaan-kosong ikon="keluarga">
      <p class="teks-tebal mb-1">Belum ada keluarga yang sesuai.</p>
      <p class="mb-3">Ubah kata pencarian, atau tambahkan keluarga baru dengan tombol di atas.</p>
      <a class="btn btn-utama" href="{{ route('keluarga.create') }}">
        <x-ikon nama="tambah-orang" />
        Tambah Keluarga
      </a>
    </x-keadaan-kosong>
  @else
    <div class="tabel-gulir tabel-gulir-keluarga">
      <table class="table table-bordered align-middle tabel-keluarga">
        <caption class="visually-hidden">Daftar keluarga hasil pencarian</caption>
        <thead>
          <tr>
            <th scope="col">Nama kepala keluarga</th>
            <th scope="col">Nomor KK</th>
            <th scope="col">Kelompok Dasawisma</th>
            <th scope="col">Anggota</th>
            <th scope="col">Keadaan</th>
            <th scope="col">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($keluarga as $k)
            <tr>
              <td class="fw-bold">{{ $k->nama_kepala }}</td>
              <td class="angka">{{ $k->no_kk ?: 'Belum diisi' }}</td>
              <td>{{ $k->dasawisma?->namaLengkap() ?? '-' }}</td>
              <td class="angka">{{ $k->anggota->count() }} orang</td>
              <td>
                @if ($k->status_data === 'ARSIP')
                  <x-lencana nada="netral">Diarsipkan</x-lencana>
                @else
                  <x-lencana nada="berhasil">Terdata</x-lencana>
                @endif
              </td>
              <td class="text-nowrap">
                <a class="btn btn-outline-dark btn-kecil" href="{{ route('keluarga.show', $k) }}">
                  <x-ikon nama="lihat" />
                  Lihat
                </a>
                <a class="btn btn-outline-dark btn-kecil" href="{{ route('keluarga.edit', $k) }}">
                  <x-ikon nama="tulis" />
                  Ubah
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="mt-3">
      {{ $keluarga->links() }}
    </div>
  @endif
@endsection
