@extends('layouts.app')

@php
  $labelTingkat = [
      'DESA' => 'Desa',
      'DUSUN' => 'Dusun',
      'RW' => 'RW',
      'RT' => 'RT',
      'DASAWISMA' => 'Dasawisma',
  ];
  $urutan = ['DESA', 'DUSUN', 'RW', 'RT', 'DASAWISMA'];
  $kelompok = $semua->groupBy('tingkat');
@endphp

@section('isi')
  <h1 class="mb-1">Wilayah dan Kelompok Dasawisma</h1>
  <p class="teks-redup mb-4">
    Susunan wilayah bertingkat dari Desa, Dusun, RW, RT, sampai kelompok Dasawisma.
    Tambahkan wilayah baru dengan formulir di bawah, dan ubah nama wilayah langsung pada daftarnya.
  </p>

  <div class="alert alert-info mb-4" role="note">
    <x-ikon nama="info" />
    <div>
      Urutan jenjang: <strong>Desa</strong> &rarr; <strong>Dusun</strong> &rarr; <strong>RW</strong> &rarr;
      <strong>RT</strong> &rarr; <strong>Dasawisma</strong>. Setiap wilayah baru harus dipasang di bawah wilayah
      setingkat di atasnya.
    </div>
  </div>

  @foreach ($urutan as $tingkat)
    @php $daftar = $kelompok->get($tingkat, collect()); @endphp

    <section class="kartu mb-4">
      <div class="bagian-kepala">
        <h2 class="h3">{{ $labelTingkat[$tingkat] }}</h2>
        <span class="teks-redup">{{ $daftar->count() }} wilayah</span>
      </div>

      @if ($daftar->isEmpty())
        <p class="teks-redup mb-0">Belum ada wilayah pada jenjang ini.</p>
      @else
        <ul class="daftar-wilayah">
          @foreach ($daftar as $w)
            <li class="baris-wilayah">
              <div class="wilayah-nama">
                <strong>{{ $w->nama }}</strong>
                <span class="teks-redup teks-kecil">
                  @if ($w->induk)
                    di bawah {{ $w->induk->namaLengkap() }}
                  @else
                    wilayah paling atas
                  @endif
                </span>
              </div>

              <form method="POST" action="{{ route('wilayah.update', $w) }}" class="wilayah-ubah">
                @csrf
                @method('PUT')
                <label class="visually-hidden" for="nama-{{ $w->id }}">Nama {{ $w->namaLengkap() }}</label>
                <input class="form-control" id="nama-{{ $w->id }}" name="nama" type="text" value="{{ $w->nama }}" required>
                <button type="submit" class="btn btn-outline-dark btn-kecil">
                  <x-ikon nama="simpan" />
                  Simpan nama
                </button>
              </form>

              @if ($tingkat !== 'DESA')
                <form method="POST" action="{{ route('wilayah.destroy', $w) }}" class="m-0"
                      onsubmit="return confirm('Hapus wilayah {{ $w->namaLengkap() }}? Wilayah hanya terhapus bila tidak memiliki wilayah bawahan dan tidak dipakai data keluarga atau akun.')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-outline-danger btn-kecil">
                    <x-ikon nama="hapus" />
                    Hapus
                  </button>
                </form>
              @endif
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  @endforeach

  <section class="kartu">
    <h2 class="h3 mb-2">Tambah wilayah</h2>
    <p class="petunjuk-bagian">Pilih jenjangnya lebih dulu, lalu pilih wilayah induk yang sesuai.</p>

    <form method="POST" action="{{ route('wilayah.store') }}">
      @csrf
      <div class="row">
        <div class="col-md-4">
          <x-pilganda nama="tingkat" label="Jenjang wilayah"
                      :pilihan="['DUSUN' => 'Dusun', 'RW' => 'RW', 'RT' => 'RT', 'DASAWISMA' => 'Kelompok Dasawisma']"
                      :nilai="old('tingkat')" wajib />
        </div>
        <div class="col-md-4">
          <label class="form-label" for="induk_id">Wilayah induk</label>
          <select class="form-select @error('induk_id') is-salah @enderror" id="induk_id" name="induk_id"
                  @error('induk_id') aria-invalid="true" aria-describedby="induk_id-salah" @enderror>
            <option value="">- Pilih wilayah induk -</option>
            @foreach ($indukUntuk as $tingkatAnak => $daftarInduk)
              @foreach ($daftarInduk as $induk)
                <option value="{{ $induk->id }}" data-untuk="{{ $tingkatAnak }}">{{ $induk->namaLengkap() }}</option>
              @endforeach
            @endforeach
          </select>
          <div class="form-text">
            Dusun di bawah Desa, RW di bawah Dusun, RT di bawah RW, dan Dasawisma di bawah RT.
          </div>
          @error('induk_id')
            <div class="pesan-salah" id="induk_id-salah">
              <x-ikon nama="gagal" />
              <span>{{ $message }}</span>
            </div>
          @enderror
        </div>
        <div class="col-md-4">
          <x-isian nama="nama" label="Nama wilayah" :nilai="old('nama')" wajib
                   bantuan="Contoh: Krajan untuk dusun, 01 untuk RW atau RT, Melati untuk Dasawisma." />
        </div>
      </div>

      <button type="submit" class="btn btn-utama">
        <x-ikon nama="tambah" />
        Tambah Wilayah
      </button>
    </form>
  </section>
@endsection

@push('skrip')
<script>
(function () {
  // Pilihan wilayah induk disaring menurut jenjang yang dipilih, agar tidak
  // ada pilihan yang mustahil dipakai.
  var tingkat = document.querySelector('#formulir-wilayah, form [name="tingkat"]');
  var induk = document.getElementById('induk_id');
  if (!tingkat || !induk) return;

  function saring() {
    var nilai = tingkat.value;
    var pertama = null;
    Array.prototype.forEach.call(induk.options, function (opt) {
      if (!opt.value) return;
      var cocok = opt.getAttribute('data-untuk') === nilai;
      opt.hidden = !cocok;
      opt.disabled = !cocok;
      if (cocok && !pertama) pertama = opt;
    });
    if (induk.selectedOptions.length && induk.selectedOptions[0].disabled) {
      induk.value = '';
    }
    if (nilai && pertama && !induk.value) {
      induk.value = pertama.value;
    }
  }

  tingkat.addEventListener('change', saring);
  saring();
})();
</script>
@endpush
