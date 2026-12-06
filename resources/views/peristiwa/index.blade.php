@extends('layouts.app')

@section('isi')
  <h1 class="mb-1">Catat Peristiwa</h1>
  <p class="teks-redup mb-4">
    Peristiwa seperti mulai hamil, kelahiran, dan kematian dicatat pada formulir keluarga yang bersangkutan,
    pada Bagian H. Pilih keluarganya di bawah ini, formulir akan terbuka langsung pada bagian peristiwa.
  </p>

  <form method="GET" action="{{ route('peristiwa.index') }}" class="kartu mb-4">
    <div class="row g-3 align-items-end">
      <div class="col-md-8">
        <label class="form-label" for="cari">Cari nama kepala keluarga</label>
        <input class="form-control" id="cari" name="cari" type="search" value="{{ $cari }}"
               autocomplete="off" placeholder="Ketik sebagian nama, lalu tekan Cari">
      </div>
      <div class="col-md-4">
        <button type="submit" class="btn btn-utama w-100">
          <x-ikon nama="cari" />
          Cari Keluarga
        </button>
      </div>
    </div>
  </form>

  <section class="kartu mb-4">
    <div class="bagian-kepala">
      <h2 class="h3">Pilih keluarga</h2>
      <span class="teks-redup">{{ $keluarga->count() }} keluarga</span>
    </div>

    @if ($keluarga->isEmpty())
      <x-keadaan-kosong ikon="keluarga">
        <p class="mb-0">Tidak ada keluarga yang sesuai dengan pencarian.</p>
      </x-keadaan-kosong>
    @else
      <div class="tabel-gulir">
        <table class="table table-bordered align-middle">
          <caption class="visually-hidden">Daftar keluarga untuk dicatat peristiwanya</caption>
          <thead>
            <tr>
              <th scope="col">Nama kepala keluarga</th>
              <th scope="col">Kelompok Dasawisma</th>
              <th scope="col">Tindakan</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($keluarga as $k)
              <tr>
                <th scope="row" class="fw-bold">{{ $k->nama_kepala }}</th>
                <td>{{ $k->dasawisma?->namaLengkap() ?? '-' }}</td>
                <td class="text-nowrap">
                  <a class="btn btn-utama btn-kecil" href="{{ route('keluarga.edit', ['keluarga' => $k, 'fokus' => 'h']) }}">
                    <x-ikon nama="kalender" />
                    Catat Peristiwa
                  </a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <section class="kartu">
    <div class="bagian-kepala">
      <h2 class="h3">Peristiwa yang sudah dicatat</h2>
    </div>

    <div class="tabel-gulir">
      <table class="table table-bordered align-middle">
        <caption class="visually-hidden">Daftar peristiwa yang sudah dicatat</caption>
        <thead>
          <tr>
            <th scope="col">Tanggal</th>
            <th scope="col">Peristiwa</th>
            <th scope="col">Keluarga</th>
            <th scope="col">Nama</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($peristiwa as $p)
            <tr>
              <td class="angka">{{ $p->tanggal->format('d-m-Y') }}</td>
              <td>{{ \App\Models\Peristiwa::JENIS[$p->jenis] ?? $p->jenis }}</td>
              <td><a href="{{ route('keluarga.show', $p->keluarga) }}">{{ $p->keluarga->nama_kepala }}</a></td>
              <td>{{ $p->anggota?->nama ?? $p->nama_bayi ?? $p->nama_meninggal ?? '-' }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="4">Belum ada peristiwa yang dicatat.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-3">
      {{ $peristiwa->links() }}
    </div>
  </section>
@endsection
