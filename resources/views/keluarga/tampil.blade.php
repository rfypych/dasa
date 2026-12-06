@extends('layouts.app')

@section('isi')
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <h1 class="mb-2">Keluarga {{ $keluarga->nama_kepala }}</h1>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <x-lencana nada="netral">{{ $keluarga->dasawisma?->namaLengkap() ?? 'Dasawisma belum ditentukan' }}</x-lencana>
        @if ($keluarga->status_data === 'ARSIP')
          <x-lencana nada="peringatan">Diarsipkan, tidak dihitung dalam rekap</x-lencana>
        @else
          <x-lencana nada="berhasil">Terdata</x-lencana>
        @endif
      </div>
      <p class="teks-redup mt-2 mb-0">
        Nomor KK: {{ $keluarga->no_kk ?: 'belum diisi' }} &middot;
        Alamat: {{ $keluarga->alamat ?: 'belum diisi' }}
      </p>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-utama" href="{{ route('keluarga.edit', $keluarga) }}">
        <x-ikon nama="tulis" />
        Ubah Data
      </a>
      <a class="btn btn-outline-dark" href="{{ route('ekspor.keluarga', $keluarga) }}">
        <x-ikon nama="unduh" />
        Workbook Keluarga Ini
      </a>
      <a class="btn btn-outline-dark" href="{{ route('keluarga.edit', ['keluarga' => $keluarga, 'fokus' => 'h']) }}">
        <x-ikon nama="kalender" />
        Catat Peristiwa
      </a>
      @if ($keluarga->status_data !== 'ARSIP')
        <a class="btn btn-outline-danger" href="{{ route('keluarga.arsip.formulir', $keluarga) }}">
          <x-ikon nama="paket" />
          Arsipkan
        </a>
      @elseif (auth()->user()->adalahPengurus())
        <form method="POST" action="{{ route('keluarga.kembalikan', $keluarga) }}" class="m-0">
          @csrf
          <button type="submit" class="btn btn-outline-dark">
            <x-ikon nama="segarkan" />
            Kembalikan dari Arsip
          </button>
        </form>
      @endif
    </div>
  </div>

  <section class="kartu mb-4">
    <div class="bagian-kepala">
      <h2 class="h3">Ringkasan keluarga</h2>
      <x-lencana nada="netral">dihitung otomatis</x-lencana>
    </div>
    <p class="petunjuk-bagian">
      Angka pada bagian ini dihitung dari data anggota dan peristiwa keluarga ini.
      Bagian ini sama dengan Bagian D pada formulir dan tidak dapat diketik.
    </p>

    <div class="panel-angka">
      <div class="row g-3">
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Anggota keluarga" :nilai="$ringkasan['jumlah_anggota']" ikon="keluarga" satuan="orang" />
        </div>
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Balita" :nilai="$ringkasan['balita']" ikon="bayi" satuan="anak" />
        </div>
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Ibu hamil" :nilai="$ringkasan['ibu_hamil']" ikon="ibu-hamil" satuan="orang" nada="peringatan" />
        </div>
        <div class="col-6 col-lg-3">
          <x-kartu-angka label="Ibu menyusui" :nilai="$ringkasan['ibu_menyusui']" ikon="tanaman" satuan="orang" />
        </div>
      </div>
    </div>

    <div class="table-responsive mt-4">
      <table class="table table-bordered align-middle tabel-ringkas mb-0">
        <caption class="visually-hidden">Rincian ringkasan keluarga</caption>
        <tbody>
          <tr>
            <th scope="row">Jumlah anggota keluarga</th>
            <td>{{ $ringkasan['jumlah_anggota'] }} orang (laki-laki {{ $ringkasan['laki_laki'] }}, perempuan {{ $ringkasan['perempuan'] }})</td>
          </tr>
          <tr><th scope="row">Jumlah KK dalam rumah</th><td>{{ $keluarga->jumlah_kk ?: 1 }} KK</td></tr>
          <tr><th scope="row">Pasangan Usia Subur</th><td>{{ $ringkasan['pus'] }} pasangan</td></tr>
          <tr><th scope="row">Wanita Usia Subur (14 sampai 50 tahun)</th><td>{{ $ringkasan['wus'] }} orang</td></tr>
          <tr><th scope="row">3 Buta (di atas 13 tahun)</th><td>{{ $ringkasan['tiga_buta'] }} orang</td></tr>
          <tr><th scope="row">Berkebutuhan khusus</th><td>{{ $ringkasan['berkebutuhan_khusus'] }} orang</td></tr>
          <tr><th scope="row">Lanjut usia (60 tahun ke atas)</th><td>{{ $ringkasan['lansia'] }} orang</td></tr>
        </tbody>
      </table>
    </div>
  </section>

  <section class="kartu mb-4">
    <div class="bagian-kepala">
      <h2 class="h3">Anggota keluarga</h2>
      <span class="teks-redup">{{ $keluarga->anggota->count() }} orang</span>
    </div>

    @if ($keluarga->anggota->isEmpty())
      <x-keadaan-kosong ikon="keluarga">
        <p class="mb-0">Belum ada anggota keluarga yang tercatat. Tekan Ubah Data untuk mengisi Bagian B.</p>
      </x-keadaan-kosong>
    @else
      <div class="tabel-gulir">
        <table class="table table-bordered align-middle">
          <caption class="visually-hidden">Daftar anggota keluarga</caption>
          <thead>
            <tr>
              <th scope="col">Nama</th>
              <th scope="col">L/P</th>
              <th scope="col">Tanggal lahir</th>
              <th scope="col">Status dalam keluarga</th>
              <th scope="col">Keadaan khusus</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($keluarga->anggota as $a)
              <tr>
                <td class="fw-bold">{{ $a->nama }}</td>
                <td>{{ $a->jenis_kelamin }}</td>
                <td class="angka">{{ $a->tanggal_lahir?->format('d-m-Y') ?: 'Belum diisi' }}</td>
                <td>{{ $a->status_dalam_keluarga ?: 'Belum diisi' }}</td>
                <td>
                  @php $st = $statusAnggota[$a->id] ?? null; @endphp
                  <div class="d-flex flex-wrap gap-1">
                    @if ($a->berkebutuhan_khusus)
                      <x-lencana nada="netral">Berkebutuhan khusus</x-lencana>
                    @endif
                    @if ($st && $st['status'] === 'HAMIL')
                      <x-lencana nada="peringatan">Sedang hamil</x-lencana>
                    @elseif ($st && $st['status'] === 'NIFAS')
                      <x-lencana nada="peringatan">Masa nifas</x-lencana>
                    @elseif ($st && $st['menyusui'])
                      <x-lencana nada="netral">Sedang menyusui</x-lencana>
                    @elseif (! $a->berkebutuhan_khusus)
                      <span class="teks-redup">-</span>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  <section class="kartu mb-4">
    <div class="bagian-kepala">
      <h2 class="h3">Hatinya PKK dan industri rumah tangga</h2>
    </div>
    <div class="row g-4">
      <div class="col-lg-6">
        <h3 class="h4">Hatinya PKK</h3>
        @if ($keluarga->hatinyaPkk->isEmpty())
          <p class="teks-redup mb-0">Belum ada tanaman, ternak, atau ikan yang dicatat.</p>
        @else
          <div class="tabel-gulir">
            <table class="table table-bordered align-middle">
              <thead>
                <tr><th scope="col">Kategori</th><th scope="col">Komoditi</th><th scope="col">Jumlah</th></tr>
              </thead>
              <tbody>
                @foreach ($keluarga->hatinyaPkk as $h)
                  <tr>
                    <td>{{ $h->kategori ?: '-' }}</td>
                    <td>{{ $h->komoditi ?: '-' }}</td>
                    <td class="angka">{{ $h->jumlah ?: '-' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>

      <div class="col-lg-6">
        <h3 class="h4">Industri rumah tangga</h3>
        @if ($keluarga->industriRumahTangga->isEmpty())
          <p class="teks-redup mb-0">Belum ada usaha rumah tangga yang dicatat.</p>
        @else
          <div class="tabel-gulir">
            <table class="table table-bordered align-middle">
              <thead>
                <tr><th scope="col">Kategori</th><th scope="col">Komoditi</th><th scope="col">Jumlah</th></tr>
              </thead>
              <tbody>
                @foreach ($keluarga->industriRumahTangga as $h)
                  <tr>
                    <td>{{ $h->kategori ?: '-' }}</td>
                    <td>{{ $h->komoditi ?: '-' }}</td>
                    <td class="angka">{{ $h->jumlah ?: '-' }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    </div>
  </section>

  <section class="kartu">
    <div class="bagian-kepala">
      <h2 class="h3">Peristiwa keluarga</h2>
      <a href="{{ route('keluarga.edit', ['keluarga' => $keluarga, 'fokus' => 'h']) }}">Tambah peristiwa</a>
    </div>

    @if ($keluarga->peristiwa->isEmpty())
      <x-keadaan-kosong ikon="kalender">
        <p class="mb-0">Belum ada peristiwa yang dicatat untuk keluarga ini.</p>
      </x-keadaan-kosong>
    @else
      <div class="tabel-gulir">
        <table class="table table-bordered align-middle">
          <caption class="visually-hidden">Daftar peristiwa keluarga</caption>
          <thead>
            <tr><th scope="col">Tanggal</th><th scope="col">Peristiwa</th><th scope="col">Nama</th><th scope="col">Keterangan</th></tr>
          </thead>
          <tbody>
            @foreach ($keluarga->peristiwa as $p)
              <tr>
                <td class="angka">{{ $p->tanggal->format('d-m-Y') }}</td>
                <td>{{ \App\Models\Peristiwa::JENIS[$p->jenis] ?? $p->jenis }}</td>
                <td>{{ $p->anggota?->nama ?? $p->nama_bayi ?? $p->nama_meninggal ?? '-' }}</td>
                <td>{{ $p->keterangan ?: '-' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>
@endsection
