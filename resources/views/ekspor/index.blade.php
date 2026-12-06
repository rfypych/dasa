@extends('layouts.app')

@section('isi')
  <h1 class="mb-1">Unduh Workbook Excel Resmi</h1>
  <p class="teks-redup mb-4">
    Workbook yang diunduh mengikuti format berkas resmi TP PKK yang dipakai desa ini, lengkap dengan 31 sheet.
  </p>

  <div class="row g-4 mb-4">
    <div class="col-lg-7">
      <section class="kartu h-100">
        <h2 class="h3 mb-3">Pilih kelompok dan tanggal</h2>

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <x-ikon nama="gagal" />
            <div>
              <strong>Workbook belum dapat diunduh.</strong>
              <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $pesan)
                  <li>{{ $pesan }}</li>
                @endforeach
              </ul>
            </div>
          </div>
        @endif

        <form method="POST" action="{{ route('ekspor.unduh') }}">
          @csrf
          <div class="mb-3">
            <label class="form-label" for="wilayah_id">
              Kelompok Dasawisma
              <span class="wajib" aria-hidden="true">*</span>
              <span class="visually-hidden">wajib dipilih</span>
            </label>
            <select class="form-select @error('wilayah_id') is-salah @enderror" id="wilayah_id" name="wilayah_id"
                    required aria-required="true"
                    @error('wilayah_id') aria-invalid="true" aria-describedby="wilayah_id-salah" @enderror>
              <option value="">- Pilih kelompok Dasawisma -</option>
              @foreach ($pilihan as $w)
                <option value="{{ $w->id }}" @selected((string) old('wilayah_id') === (string) $w->id)>{{ $w->namaLengkap() }}</option>
              @endforeach
            </select>
            @error('wilayah_id')
              <div class="pesan-salah" id="wilayah_id-salah">
                <x-ikon nama="gagal" />
                <span>{{ $message }}</span>
              </div>
            @enderror
          </div>

          <div class="mb-4">
            <label class="form-label" for="tanggal">Tanggal acuan</label>
            <input class="form-control @error('tanggal') is-salah @enderror" id="tanggal" name="tanggal" type="date"
                   value="{{ old('tanggal', now()->toDateString()) }}"
                   @error('tanggal') aria-invalid="true" aria-describedby="tanggal-bantuan tanggal-salah" @else aria-describedby="tanggal-bantuan" @enderror>
            <div class="form-text" id="tanggal-bantuan">
              Angka pada workbook dihitung menurut keadaan pada tanggal ini.
            </div>
            @error('tanggal')
              <div class="pesan-salah" id="tanggal-salah">
                <x-ikon nama="gagal" />
                <span>{{ $message }}</span>
              </div>
            @enderror
          </div>

          <button type="submit" class="btn btn-utama">
            <x-ikon nama="unduh" />
            Unduh Workbook Excel
          </button>
        </form>
      </section>
    </div>

    <div class="col-lg-5">
      <section class="kartu h-100">
        <h2 class="h3 mb-3">Isi workbook</h2>
        <p>
          Workbook resmi adalah buku satu kelompok Dasawisma: sheet formulirnya terisi keluarga pertama menurut
          abjad pada kelompok itu, sedangkan seluruh sheet rekapnya terisi lengkap untuk kelompok itu dan jenjang
          RT, RW, Dusun, sampai Desa di atasnya.
        </p>
        <p class="mb-0">
          Untuk workbook yang sheet formulirnya terisi keluarga tertentu, gunakan tombol
          <strong>Workbook Keluarga Ini</strong> pada halaman rincian keluarga.
        </p>
      </section>
    </div>
  </div>

  <div class="alert alert-info" role="note">
    <x-ikon nama="info" />
    <div>
      Berkas disimpan dengan nama kelompok dan tanggal acuan, sehingga dapat diarsipkan bersama laporan bulanan.
      Bila unduhan tidak dimulai, periksa izin penyimpanan berkas pada peramban.
    </div>
  </div>
@endsection
