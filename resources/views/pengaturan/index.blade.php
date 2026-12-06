@extends('layouts.app')

@section('isi')
  <h1 class="mb-1">Pengaturan</h1>
  <p class="teks-redup mb-4">
    Seluruh keputusan milik desa diatur di halaman ini dan tidak ditulis di dalam program,
    sehingga desa dapat mengubahnya sendiri tanpa bantuan pembuat aplikasi.
  </p>

  <section class="kartu mb-4">
    <h2 class="h3 mb-2">Identitas desa</h2>
    <p class="petunjuk-bagian">Identitas ini tercetak pada kepala halaman dan pada lembar laporan.</p>

    <form method="POST" action="{{ route('pengaturan.identitas') }}">
      @csrf
      <div class="row">
        <div class="col-md-6"><x-isian nama="nama_aplikasi" label="Nama aplikasi" :nilai="$identitas['nama_aplikasi']" /></div>
        <div class="col-md-6"><x-isian nama="nama_desa" label="Nama desa" :nilai="$identitas['nama_desa']" /></div>
        <div class="col-md-6"><x-isian nama="kecamatan" label="Kecamatan" :nilai="$identitas['kecamatan']" /></div>
        <div class="col-md-6"><x-isian nama="kabupaten" label="Kabupaten" :nilai="$identitas['kabupaten']" /></div>
        <div class="col-md-6"><x-isian nama="provinsi" label="Provinsi" :nilai="$identitas['provinsi']" /></div>
        <div class="col-md-6"><x-isian nama="nama_ketua_pkk" label="Nama Ketua TP PKK Desa" :nilai="$identitas['nama_ketua_pkk']" /></div>
        <div class="col-md-6"><x-isian nama="nama_kepala_desa" label="Nama Kepala Desa" :nilai="$identitas['nama_kepala_desa']" /></div>
      </div>

      <button type="submit" class="btn btn-utama">
        <x-ikon nama="simpan" />
        Simpan Identitas
      </button>
    </form>
  </section>

  <section class="kartu mb-4">
    <h2 class="h3 mb-2">Periode dan kunci periode</h2>
    <p class="petunjuk-bagian">
      Periode yang dikunci membekukan data pada rentang tanggalnya: selama ada periode terkunci yang mencakup
      hari ini, data keluarga tidak dapat diubah. Kunci periode sesudah rekap diserahkan.
    </p>

    <div class="table-responsive mb-4">
      <table class="table table-bordered align-middle">
        <caption class="visually-hidden">Daftar periode pendataan</caption>
        <thead>
          <tr>
            <th scope="col">Nama periode</th>
            <th scope="col">Tanggal mulai</th>
            <th scope="col">Tanggal selesai</th>
            <th scope="col">Keadaan</th>
            <th scope="col">Tindakan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($periode as $p)
            <tr>
              <th scope="row" class="fw-bold">{{ $p->nama }}</th>
              <td class="angka">{{ $p->tanggal_mulai?->format('d-m-Y') ?? '-' }}</td>
              <td class="angka">{{ $p->tanggal_selesai?->format('d-m-Y') ?? '-' }}</td>
              <td>
                @if ($p->terkunci)
                  <x-lencana nada="peringatan">Terkunci</x-lencana>
                @else
                  <x-lencana nada="berhasil">Terbuka</x-lencana>
                @endif
              </td>
              <td>
                @if ($p->terkunci)
                  <form method="POST" action="{{ route('pengaturan.periode.buka', $p) }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-dark btn-kecil">
                      <x-ikon nama="buka-kunci" />
                      Buka Kunci
                    </button>
                  </form>
                @else
                  <form method="POST" action="{{ route('pengaturan.periode.kunci', $p) }}" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-kecil">
                      <x-ikon nama="kunci" />
                      Kunci Periode
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5">Belum ada periode yang dibuat.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <h3 class="h4">Tambah periode</h3>
    <form method="POST" action="{{ route('pengaturan.periode.simpan') }}" class="row g-3 align-items-end">
      @csrf
      <div class="col-md-4">
        <x-isian nama="nama" label="Nama periode baru" :nilai="old('nama')" bantuan="Contoh: Tahun 2026" wajib />
      </div>
      <div class="col-md-3">
        <label class="form-label" for="tanggal_mulai">Tanggal mulai</label>
        <input class="form-control" id="tanggal_mulai" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai') }}">
      </div>
      <div class="col-md-3">
        <label class="form-label" for="tanggal_selesai">Tanggal selesai</label>
        <input class="form-control" id="tanggal_selesai" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai') }}">
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-utama w-100">
          <x-ikon nama="tambah" />
          Tambah
        </button>
      </div>
    </form>
  </section>

  <section class="kartu mb-4">
    <h2 class="h3 mb-2">Cadangan data</h2>
    <p>
      Seluruh data aplikasi tersimpan dalam satu berkas basis data. Unduh cadangannya secara berkala,
      misalnya setiap minggu, dan simpan salinannya di tempat yang berbeda dari komputer desa,
      misalnya pada diska lepas milik Sekretaris PKK.
    </p>
    <a class="btn btn-utama" href="{{ route('pengaturan.cadangan') }}">
      <x-ikon nama="unduh" />
      Unduh Cadangan Data Sekarang
    </a>
  </section>

  <section class="kartu mb-4">
    <h2 class="h3 mb-2">Memulihkan data dari cadangan</h2>
    <div class="alert alert-danger" role="alert">
      <x-ikon nama="peringatan" />
      <div>
        Pemulihan akan <strong>menimpa seluruh data yang ada sekarang</strong> dengan isi berkas cadangan.
        Sebelum penimpaan, aplikasi menyimpan satu salinan pengaman dari data yang sedang berjalan.
        Sesudah pemulihan, Anda akan diminta masuk kembali.
      </div>
    </div>

    <form method="POST" action="{{ route('pengaturan.pulihkan') }}" enctype="multipart/form-data">
      @csrf
      <div class="mb-3">
        <label class="form-label" for="berkas_cadangan">Pilih berkas cadangan</label>
        <input class="form-control @error('berkas_cadangan') is-salah @enderror"
               id="berkas_cadangan" name="berkas_cadangan" type="file" required
               aria-describedby="berkas_cadangan-bantuan @error('berkas_cadangan') berkas_cadangan-salah @enderror">
        <div class="form-text" id="berkas_cadangan-bantuan">
          Berkas cadangan yang dibuat aplikasi ini berakhiran .sqlite.
        </div>
        @error('berkas_cadangan')
          <div class="pesan-salah" id="berkas_cadangan-salah">
            <x-ikon nama="gagal" />
            <span>{{ $message }}</span>
          </div>
        @enderror
      </div>

      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="paham" id="paham" value="1" required>
        <label class="form-check-label" for="paham">
          Saya paham bahwa data sekarang akan ditimpa oleh isi berkas cadangan ini.
        </label>
      </div>

      <button type="submit" class="btn btn-danger">
        <x-ikon nama="segarkan" />
        Pulihkan Data dari Cadangan Ini
      </button>
    </form>
  </section>

  <section class="kartu">
    <h2 class="h3 mb-3">Riwayat perubahan terakhir</h2>
    <div class="tabel-gulir">
      <table class="table table-bordered align-middle">
        <caption class="visually-hidden">Catatan perubahan terakhir</caption>
        <thead>
          <tr>
            <th scope="col">Waktu</th>
            <th scope="col">Pengguna</th>
            <th scope="col">Kegiatan</th>
            <th scope="col">Keterangan</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($riwayat as $r)
            <tr>
              <td class="angka">{{ $r->created_at->format('d-m-Y H.i') }}</td>
              <td>{{ $r->pengguna?->name ?? 'Sistem' }}</td>
              <td>{{ $r->aksi }}</td>
              <td>{{ $r->keterangan ?: '-' }}</td>
            </tr>
          @empty
            <tr><td colspan="4">Belum ada riwayat perubahan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
@endsection
