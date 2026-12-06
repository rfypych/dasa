@extends('layouts.app')

@section('isi')
  <h1 class="mb-2">{{ $keluarga ? 'Ubah Data Keluarga ' . $keluarga->nama_kepala : 'Tambah Keluarga Baru' }}</h1>

  <p class="petunjuk-bagian">
    Satu formulir untuk seluruh data keluarga. Isi bagian A sampai H, lalu tekan
    <strong>Simpan Data Keluarga</strong> pada bilah di bawah layar.
  </p>

  @if ($dariDraf)
    <div class="alert alert-warning" role="alert">
      <x-ikon nama="peringatan" />
      <div>
        Formulir ini dimuat dari isian yang tersimpan otomatis dan belum ditekan tombol Simpannya.
        Periksa kembali isinya, lalu tekan Simpan Data Keluarga.
      </div>
    </div>
  @endif

  <x-ringkasan-kesalahan />

  @php
    $peta = [
      'A' => 'Keluarga',
      'B' => 'Anggota',
      'C' => 'Kegiatan',
      'D' => 'Ringkasan',
      'E' => 'Rumah',
      'F' => 'Hatinya',
      'G' => 'Usaha',
      'H' => 'Peristiwa',
    ];
  @endphp

  <div class="peta-bagian" aria-label="Peta bagian formulir">
    <div class="container">
      <div class="isi-peta">
        <div class="kemajuan">
          <span id="kemajuan-teks">Sudah terisi 0 dari 7 bagian</span>
          <progress id="kemajuan-bilah" value="0" max="7">0 dari 7 bagian</progress>
        </div>
        <ul class="daftar-bagian">
          @foreach ($peta as $huruf => $namaBagian)
            <li>
              <a class="tautan-bagian" href="#bagian-{{ strtolower($huruf) }}"
                 data-bagian-target="{{ $huruf }}" data-keadaan="kosong"
                 aria-label="Bagian {{ $huruf }}: {{ $namaBagian }}">
                <span class="huruf" aria-hidden="true">{{ $huruf }}</span>
                <span class="nama-bagian">{{ $namaBagian }}</span>
              </a>
            </li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>

  <form method="POST" id="formulir-terpadu" novalidate
        action="{{ $keluarga ? route('keluarga.update', $keluarga) : route('keluarga.store') }}">
    @csrf
    @if ($keluarga) @method('PUT') @endif
    <input type="hidden" name="keluarga_id" value="{{ $keluarga?->id }}">

    {{-- Bagian A --}}
    <section class="bagian-formulir" id="bagian-a" data-bagian="A">
      <div class="bagian-kepala">
        <h2><span class="nomor-bagian" aria-hidden="true">A</span> Keluarga dan Wilayahnya</h2>
      </div>
      <p class="petunjuk-bagian">Tulis nama kepala keluarga persis seperti pada Kartu Keluarga.</p>
      <div class="row">
        <div class="col-md-6">
          <label class="form-label" for="{{ \App\Support\Medan::id('keluarga[dasawisma_id]') }}">
            Kelompok Dasawisma<span class="wajib" aria-hidden="true">*</span><span class="visually-hidden"> wajib diisi</span>
          </label>
          @php $salahDasawisma = $errors->first('keluarga.dasawisma_id'); @endphp
          <select class="form-select @if ($salahDasawisma) is-salah @endif"
                  id="{{ \App\Support\Medan::id('keluarga[dasawisma_id]') }}"
                  name="keluarga[dasawisma_id]" required aria-required="true"
                  @if ($salahDasawisma) aria-invalid="true" aria-describedby="medan-keluarga-dasawisma-id-salah" @endif>
            <option value="">- Pilih kelompok Dasawisma -</option>
            @foreach ($daftarDasawisma as $d)
              <option value="{{ $d['id'] }}" @selected((string) ($form['keluarga']['dasawisma_id'] ?? '') === (string) $d['id'])>{{ $d['label'] }}</option>
            @endforeach
          </select>
          @if ($salahDasawisma)
            <div class="pesan-salah" id="medan-keluarga-dasawisma-id-salah">
              <x-ikon nama="gagal" />
              <span>{{ $salahDasawisma }}</span>
            </div>
          @endif
        </div>
        <div class="col-md-6">
          <x-isian nama="keluarga[no_kk]" label="Nomor KK (16 angka)" :nilai="$form['keluarga']['no_kk'] ?? ''" angka
                   bantuan="Boleh dikosongkan bila KK belum ada, dan diisi kemudian." />
        </div>
        <div class="col-md-6">
          <x-isian nama="keluarga[nama_kepala]" label="Nama kepala keluarga" :nilai="$form['keluarga']['nama_kepala'] ?? ''" wajib />
        </div>
        <div class="col-md-6">
          <x-isian nama="keluarga[alamat]" label="Alamat rumah" :nilai="$form['keluarga']['alamat'] ?? ''"
                   bantuan="Contoh: RT 01, Dusun Krajan." />
        </div>
        <div class="col-md-6">
          <x-isian nama="keluarga[jumlah_kk]" label="Jumlah KK dalam rumah ini" :nilai="$form['keluarga']['jumlah_kk'] ?? 1" angka
                   bantuan="Biasanya 1. Isi lebih dari 1 bila satu rumah dihuni lebih dari satu kartu keluarga." />
        </div>
      </div>
    </section>

    {{-- Bagian B --}}
    <section id="bagian-b" data-bagian="B">
      <div class="bagian-formulir">
        <div class="bagian-kepala">
          <h2><span class="nomor-bagian" aria-hidden="true">B</span> Data Setiap Anggota Keluarga</h2>
        </div>
        <p class="petunjuk-bagian">
          Isi satu blok untuk setiap orang yang tinggal dalam rumah ini, dimulai dari kepala keluarga.
          Keterangan ini menjadi sheet <em>data warga</em> pada workbook resmi.
        </p>
        <p class="form-text">
          Semua anggota tersimpan tanpa batas. Lembar <em>Data Keluarga</em> pada workbook resmi memuat 7 anggota
          pertama, sedangkan lembar <em>Catatan Keluarga</em> memuat 28 anggota pertama. Anggota selebihnya tetap
          tersimpan dan ikut dihitung pada rekap.
        </p>
      </div>

      <div id="daftar-anggota">
        @foreach ($form['anggota'] as $i => $a)
          @include('keluarga._blok_anggota', ['i' => $i, 'a' => $a])
        @endforeach

        {{-- Keluarga baru selalu dimulai dengan satu baris kosong agar kader langsung
             melihat medan yang harus diisi, tanpa harus menekan tombol lebih dulu. --}}
        @if (count($form['anggota']) === 0)
          @include('keluarga._blok_anggota', ['i' => 0, 'a' => []])
        @endif
      </div>

      <button type="button" class="btn btn-utama mb-4" id="tambah-anggota">
        <x-ikon nama="tambah-orang" />
        Tambah Anggota Keluarga
      </button>
    </section>

    {{-- Bagian C --}}
    <section class="bagian-formulir" id="bagian-c" data-bagian="C">
      <div class="bagian-kepala">
        <h2><span class="nomor-bagian" aria-hidden="true">C</span> Kegiatan Warga Setiap Anggota</h2>
      </div>
      <p class="petunjuk-bagian">
        Untuk setiap anggota, tandai kegiatan yang diikutinya. Bagian ini menjadi sheet <em>kegiatan warga</em>
        dan kolom kegiatan pada catatan keluarga.
      </p>
      <div id="daftar-kegiatan">
        @foreach ($form['anggota'] as $i => $a)
          @include('keluarga._blok_kegiatan', ['i' => $i, 'a' => $a])
        @endforeach
      </div>
      <p class="petunjuk-bagian mb-0" data-hint-kosong="daftar-kegiatan" @if (count($form['anggota']) > 0) hidden @endif>
        Kegiatan warga dapat ditandai sesudah ada anggota keluarga yang diisi pada Bagian B.
        Setiap anggota yang ditambahkan akan muncul di sini dengan sendirinya.
      </p>
    </section>

    {{-- Bagian D --}}
    <section class="bagian-formulir" id="bagian-d" data-bagian="D" data-otomatis="true">
      <div class="bagian-kepala">
        <h2><span class="nomor-bagian" aria-hidden="true">D</span> Ringkasan Keluarga</h2>
        <x-lencana nada="netral">dihitung otomatis</x-lencana>
      </div>
      <p class="petunjuk-bagian">
        Bagian ini dihitung oleh aplikasi dari Bagian B dan Bagian H, mengikuti cara pengisian data keluarga.
        Bagian ini tidak dapat diketik. Angka inilah yang naik ke rekap Dasawisma, RT, RW, Dusun, dan Desa.
      </p>

      @if ($ringkasan)
        <div class="table-responsive">
          <table class="table table-bordered tabel-ringkas align-middle">
            <tbody>
              <tr><th scope="row">Jumlah anggota keluarga</th><td>{{ $ringkasan['jumlah_anggota'] }} orang</td></tr>
              <tr><th scope="row">Jumlah KK dalam rumah</th><td>{{ $ringkasan['jumlah_kk'] }} KK</td></tr>
              <tr><th scope="row">Balita</th><td>{{ $ringkasan['balita'] }} anak</td></tr>
              <tr><th scope="row">Pasangan Usia Subur</th><td>{{ $ringkasan['pus'] }} orang</td></tr>
              <tr><th scope="row">Wanita Usia Subur</th><td>{{ $ringkasan['wus'] }} orang</td></tr>
              <tr><th scope="row">3 Buta</th><td>{{ $ringkasan['tiga_buta'] }} orang</td></tr>
              <tr><th scope="row">Berkebutuhan khusus</th><td>{{ $ringkasan['berkebutuhan_khusus'] }} orang</td></tr>
              <tr><th scope="row">Ibu hamil</th><td>{{ $ringkasan['ibu_hamil'] }} orang</td></tr>
              <tr><th scope="row">Ibu menyusui</th><td>{{ $ringkasan['ibu_menyusui'] }} orang</td></tr>
              <tr><th scope="row">Lanjut usia</th><td>{{ $ringkasan['lansia'] }} orang</td></tr>
            </tbody>
          </table>
        </div>
        <p class="form-text mt-2">Angka di atas berasal dari data tersimpan terakhir. Sesudah perubahan disimpan, angka ini dihitung ulang.</p>
      @else
        <p class="mb-0">Ringkasan akan muncul sesudah keluarga ini disimpan pertama kali.</p>
      @endif
    </section>

    {{-- Bagian E --}}
    <section class="bagian-formulir" id="bagian-e" data-bagian="E">
      <div class="bagian-kepala">
        <h2><span class="nomor-bagian" aria-hidden="true">E</span> Keadaan Rumah dan Kegiatan Keluarga</h2>
      </div>
      <p class="petunjuk-bagian">
        Isi menurut keadaan rumah yang sebenarnya pada saat didata. Kriteria rumah diisi menurut pedoman rumah sehat.
      </p>
      @php $ke = $form['keluarga']; @endphp
      <div class="row">
        <div class="col-md-6">
          <x-pilganda nama="keluarga[makanan_pokok]" label="Makanan pokok sehari-hari" :pilihan="\App\Support\Pilihan::makananPokok()" :nilai="$ke['makanan_pokok'] ?? ''" />
        </div>
        <div class="col-md-6">
          <x-ya-tidak nama="keluarga[punya_jamban]" label="Mempunyai jamban keluarga" :nilai="$ke['punya_jamban'] ?? null" />
        </div>
        <div class="col-md-6">
          <x-pilganda nama="keluarga[jenis_jamban]" label="Jenis jamban dan tempat pembuangan akhir tinja" :pilihan="\App\Support\Pilihan::jenisJamban()" :nilai="$ke['jenis_jamban'] ?? ''" />
        </div>
        <div class="col-md-6">
          <x-isian nama="keluarga[jumlah_jamban]" label="Jumlah jamban" :nilai="$ke['jumlah_jamban'] ?? ''" angka />
        </div>
        <div class="col-md-6">
          <x-pilganda nama="keluarga[sumber_air]" label="Sumber air keluarga" :pilihan="\App\Support\Pilihan::sumberAir()" :nilai="$ke['sumber_air'] ?? ''" />
        </div>
        <div class="col-md-6">
          <x-ya-tidak nama="keluarga[tempat_sampah]" label="Mempunyai tempat pembuangan sampah" :nilai="$ke['tempat_sampah'] ?? null" />
        </div>
        <div class="col-md-6">
          <x-ya-tidak nama="keluarga[saluran_air_limbah]" label="Mempunyai saluran pembuangan air limbah (SPAL)" :nilai="$ke['saluran_air_limbah'] ?? null" />
        </div>
        <div class="col-md-6">
          <x-pilganda nama="keluarga[kriteria_rumah]" label="Kriteria rumah" :pilihan="\App\Support\Pilihan::kriteriaRumah()" :nilai="$ke['kriteria_rumah'] ?? ''" />
        </div>
        <div class="col-md-6">
          <x-ya-tidak nama="keluarga[ikut_up2k]" label="Mengikuti UP2K (Usaha Peningkatan Pendapatan Keluarga)" :nilai="$ke['ikut_up2k'] ?? null" />
        </div>
        <div class="col-md-6">
          <x-isian nama="keluarga[jenis_usaha_up2k]" label="Jenis usaha UP2K" :nilai="$ke['jenis_usaha_up2k'] ?? ''"
                   bantuan="Contoh: warung, menjahit, catering. Kosongkan bila tidak mengikuti UP2K." />
        </div>
        <div class="col-md-6">
          <x-ya-tidak nama="keluarga[usaha_kesehatan_lingkungan]" label="Melakukan usaha kesehatan lingkungan" :nilai="$ke['usaha_kesehatan_lingkungan'] ?? null" />
        </div>
      </div>
    </section>

    {{-- Bagian F --}}
    <section class="bagian-formulir" id="bagian-f" data-bagian="F">
      <div class="bagian-kepala">
        <h2><span class="nomor-bagian" aria-hidden="true">F</span> Hatinya PKK</h2>
      </div>
      <p class="petunjuk-bagian">
        Tulis setiap tanaman, ternak, atau ikan yang dipelihara keluarga ini pada pekarangannya,
        satu baris untuk setiap komoditi. Contoh: kategori Tanaman Sayur, komoditi cabai, jumlah 10 polibag.
      </p>
      <div id="daftar-hatinya">
        @foreach ($form['hatinya'] as $i => $h)
          @include('keluarga._baris_usaha', ['i' => $i, 'h' => $h, 'jenis' => 'hatinya'])
        @endforeach
      </div>
      <p class="petunjuk-bagian" data-hint-kosong="daftar-hatinya" @if (count($form['hatinya']) > 0) hidden @endif>
        Belum ada tanaman, ternak, atau ikan yang dicatat. Bagian ini boleh dikosongkan bila keluarga
        tidak memelihara apa pun di pekarangan.
      </p>
      <button type="button" class="btn btn-outline-dark" id="tambah-hatinya">
        <x-ikon nama="tambah" />
        Tambah Baris Hatinya PKK
      </button>
    </section>

    {{-- Bagian G --}}
    <section class="bagian-formulir" id="bagian-g" data-bagian="G">
      <div class="bagian-kepala">
        <h2><span class="nomor-bagian" aria-hidden="true">G</span> Industri Rumah Tangga</h2>
      </div>
      <p class="petunjuk-bagian">
        Tulis setiap usaha yang dikerjakan dari rumah ini, satu baris untuk setiap jenis usaha.
        Contoh: kategori Makanan, komoditi keripik singkong, jumlah 20 bungkus per minggu.
      </p>
      <div id="daftar-industri">
        @foreach ($form['industri'] as $i => $h)
          @include('keluarga._baris_usaha', ['i' => $i, 'h' => $h, 'jenis' => 'industri'])
        @endforeach
      </div>
      <p class="petunjuk-bagian" data-hint-kosong="daftar-industri" @if (count($form['industri']) > 0) hidden @endif>
        Belum ada usaha rumah tangga yang dicatat. Bagian ini boleh dikosongkan bila keluarga
        tidak menjalankan usaha dari rumah.
      </p>
      <button type="button" class="btn btn-outline-dark" id="tambah-industri">
        <x-ikon nama="tambah" />
        Tambah Baris Industri Rumah Tangga
      </button>
    </section>

    {{-- Bagian H --}}
    <section id="bagian-h" data-bagian="H">
      <div class="bagian-formulir">
        <div class="bagian-kepala">
          <h2><span class="nomor-bagian" aria-hidden="true">H</span> Peristiwa Ibu, Bayi, dan Balita</h2>
        </div>
        <p class="petunjuk-bagian">
          Catat setiap peristiwa pada keluarga ini: mulai hamil, melahirkan, masa nifas selesai, berhenti menyusui,
          kehamilan berakhir, dan kematian. Dari catatan inilah status ibu hamil dan ibu menyusui pada rekap dihitung,
          jadi tanggalnya jangan sampai keliru.
        </p>
      </div>

      <div id="daftar-peristiwa">
        @foreach ($form['peristiwa'] as $i => $p)
          @include('keluarga._baris_peristiwa', ['i' => $i, 'p' => $p])
        @endforeach
      </div>

      <p class="petunjuk-bagian" data-hint-kosong="daftar-peristiwa" @if (count($form['peristiwa']) > 0) hidden @endif>
        Belum ada peristiwa yang dicatat. Bagian ini boleh dikosongkan bila keluarga ini tidak
        mengalami kehamilan, kelahiran, atau kematian pada periode pendataan.
      </p>

      <button type="button" class="btn btn-utama" id="tambah-peristiwa">
        <x-ikon nama="tambah" />
        Tambah Peristiwa
      </button>
    </section>

    <div class="ruang-bilah-simpan" aria-hidden="true"></div>
  </form>

  <div class="bilah-simpan">
    <div class="container">
      <div class="isi-bilah">
        <button type="submit" form="formulir-terpadu" class="btn btn-utama" id="tombol-simpan">
          <x-ikon nama="simpan" />
          {{ $keluarga ? 'Simpan Perubahan' : 'Simpan Data Keluarga' }}
        </button>
        <a class="btn btn-outline-dark" href="{{ $keluarga ? route('keluarga.show', $keluarga) : route('keluarga.index') }}">
          Batal
        </a>
        <div class="status-draf" id="status-draf" data-keadaan="diam" aria-live="polite">
          <span id="status-draf-teks">Isian tersimpan otomatis saat Anda mengetik.</span>
        </div>
      </div>
    </div>
  </div>

  @php
    /* Penanda indeks pada templat. Harus alfanumerik: Medan::id() membuang
       garis bawah, sehingga penanda seperti __I__ berubah menjadi huruf I di
       dalam id dan tidak ikut terganti saat templat disisipkan. */
    $templatIndeks = 'idx999';
  @endphp
  <template id="templat-anggota">@include('keluarga._blok_anggota', ['i' => $templatIndeks, 'a' => []])</template>
  <template id="templat-kegiatan">@include('keluarga._blok_kegiatan', ['i' => $templatIndeks, 'a' => []])</template>
  <template id="templat-hatinya">@include('keluarga._baris_usaha', ['i' => $templatIndeks, 'h' => [], 'jenis' => 'hatinya'])</template>
  <template id="templat-industri">@include('keluarga._baris_usaha', ['i' => $templatIndeks, 'h' => [], 'jenis' => 'industri'])</template>
  <template id="templat-peristiwa">@include('keluarga._baris_peristiwa', ['i' => $templatIndeks, 'p' => []])</template>
@endsection

@push('skrip')
<script>
(function () {
  // Penanda untuk CSS: halaman ini punya peta bagian yang menempel di atas,
  // sehingga lompatan ke bagian perlu diberi jarak.
  document.documentElement.classList.add('ada-peta');

  const formulir = document.getElementById('formulir-terpadu');
  const daftarAnggota = document.getElementById('daftar-anggota');
  const daftarKegiatan = document.getElementById('daftar-kegiatan');
  const penandaIndeks = @json($templatIndeks);

  /* Keadaan awal pilihan (radio dan kotak centang) dicatat agar kemajuan
     bagian tidak menghitung pilihan bawaan sebagai isian yang sudah diisi. */
  const keadaanAwal = new WeakMap();

  function catatKeadaanAwal(akar) {
    if (!akar) return;
    akar.querySelectorAll('input[type="radio"], input[type="checkbox"]').forEach(function (el) {
      if (!keadaanAwal.has(el)) keadaanAwal.set(el, el.checked);
    });
  }

  function indeksBaru(wadah) {
    let maks = -1;
    wadah.querySelectorAll('[data-indeks]').forEach(function (el) {
      const n = parseInt(el.getAttribute('data-indeks'), 10);
      if (!isNaN(n) && n > maks) maks = n;
    });
    return maks + 1;
  }

  function sisipDariTemplat(idTemplat, wadah, indeks) {
    const templat = document.getElementById(idTemplat);
    if (!templat) return;
    const html = templat.innerHTML.split(penandaIndeks).join(indeks);
    wadah.insertAdjacentHTML('beforeend', html);
    catatKeadaanAwal(wadah);
  }

  function segarkanNomor() {
    document.querySelectorAll('#daftar-anggota .blok-anggota').forEach(function (blok, urut) {
      blok.querySelectorAll('.nomor-anggota').forEach(function (el) { el.textContent = urut + 1; });
    });
    document.querySelectorAll('#daftar-peristiwa .baris-peristiwa').forEach(function (blok, urut) {
      blok.querySelectorAll('.nomor-peristiwa').forEach(function (el) { el.textContent = urut + 1; });
    });
  }

  /* Setiap baris anggota harus punya satu blok kegiatan. Baris kosong bawaan
     pada formulir baru belum punya blok kegiatan, jadi dilengkapi di sini. */
  function pastikanKegiatan() {
    document.querySelectorAll('#daftar-anggota .blok-anggota').forEach(function (blok) {
      const indeks = blok.getAttribute('data-indeks');
      if (!daftarKegiatan.querySelector('.blok-kegiatan[data-indeks="' + indeks + '"]')) {
        sisipDariTemplat('templat-kegiatan', daftarKegiatan, indeks);
      }
    });
  }

  /* Keterangan "belum ada baris" pada bagian C, F, G, dan H hanya ditampilkan
     selama daftarnya benar-benar kosong. */
  function segarkanKosong() {
    document.querySelectorAll('[data-hint-kosong]').forEach(function (hint) {
      const daftar = document.getElementById(hint.getAttribute('data-hint-kosong'));
      if (!daftar) return;
      hint.hidden = daftar.querySelector('.blok-kegiatan, .baris-usaha, .baris-peristiwa') !== null;
    });
  }

  function segarkanPilihanIbu() {
    const nama = [];
    document.querySelectorAll('#daftar-anggota .blok-anggota').forEach(function (blok) {
      const masukan = blok.querySelector('input[name$="[nama]"]');
      nama.push(masukan ? masukan.value : '');
      const judul = blok.querySelector('.nama-judul-anggota');
      if (judul) judul.textContent = (masukan && masukan.value) ? masukan.value : 'belum diisi';
    });
    document.querySelectorAll('#daftar-kegiatan .blok-kegiatan').forEach(function (blok, urut) {
      const judul = blok.querySelector('.nama-kegiatan-anggota');
      if (judul) judul.textContent = nama[urut] || '';
    });
    document.querySelectorAll('select.pilihan-ibu').forEach(function (sel) {
      const terpilih = sel.getAttribute('data-terpilih') || sel.value;
      sel.innerHTML = '<option value="">- Pilih nama ibu -</option>';
      nama.forEach(function (n, urut) {
        const opt = document.createElement('option');
        opt.value = urut;
        opt.textContent = n || ('Anggota ke-' + (urut + 1));
        sel.appendChild(opt);
      });
      if (terpilih !== '' && terpilih !== null && parseInt(terpilih, 10) < nama.length) {
        sel.value = terpilih;
      }
    });
  }

  /* Bagian peristiwa yang tidak berhubungan dengan jenis peristiwa
     disembunyikan agar isian yang tidak perlu tidak membingungkan.
     Saat JavaScript mati, seluruh isian tetap tampil. */
  function segarkanKelompokPeristiwa() {
    document.querySelectorAll('#daftar-peristiwa .baris-peristiwa').forEach(function (baris) {
      const jenis = baris.querySelector('select[name$="[jenis]"]');
      const nilai = jenis ? jenis.value : '';
      const kelahiran = baris.querySelector('[data-kelompok-peristiwa="kelahiran"]');
      const kematian = baris.querySelector('[data-kelompok-peristiwa="kematian"]');
      const perluLahir = nilai === 'MELAHIRKAN' || nilai === 'KELAHIRAN';
      const perluMati = nilai === 'KEMATIAN';
      if (kelahiran) kelahiran.hidden = !perluLahir;
      if (kematian) kematian.hidden = !perluMati;
    });
  }

  function perbaruiPetaDanKemajuan() {
    let bisaDiisi = 0;
    let sudahTerisi = 0;

    document.querySelectorAll('[data-bagian]').forEach(function (bagian) {
      const otomatis = bagian.hasAttribute('data-otomatis');
      const kontrol = bagian.querySelectorAll('input, select, textarea');
      let adaIsi = false;
      let adaSalah = false;

      kontrol.forEach(function (el) {
        if (el.type === 'hidden') return;
        if (el.getAttribute('aria-invalid') === 'true' || el.classList.contains('is-salah')) {
          adaSalah = true;
        }
        if (el.type === 'radio' || el.type === 'checkbox') {
          if (el.checked && keadaanAwal.get(el) !== true) adaIsi = true;
        } else if (el.value && el.value.trim() !== '') {
          adaIsi = true;
        }
      });

      const huruf = bagian.getAttribute('data-bagian');
      const tautan = document.querySelector('.tautan-bagian[data-bagian-target="' + huruf + '"]');
      if (tautan) {
        if (adaSalah) tautan.setAttribute('data-keadaan', 'salah');
        else if (otomatis) tautan.setAttribute('data-keadaan', 'otomatis');
        else if (adaIsi) tautan.setAttribute('data-keadaan', 'terisi');
        else tautan.setAttribute('data-keadaan', 'kosong');
      }

      if (!otomatis) {
        bisaDiisi++;
        if (adaIsi) sudahTerisi++;
      }
    });

    const teks = document.getElementById('kemajuan-teks');
    const bilah = document.getElementById('kemajuan-bilah');
    if (teks) teks.textContent = 'Sudah terisi ' + sudahTerisi + ' dari ' + bisaDiisi + ' bagian';
    if (bilah) {
      bilah.max = bisaDiisi;
      bilah.value = sudahTerisi;
    }
  }

  document.getElementById('tambah-anggota').addEventListener('click', function () {
    const indeks = indeksBaru(daftarAnggota);
    sisipDariTemplat('templat-anggota', daftarAnggota, indeks);
    sisipDariTemplat('templat-kegiatan', daftarKegiatan, indeks);
    segarkanNomor();
    segarkanPilihanIbu();
    tandaiKotor();
    perbaruiPetaDanKemajuan();
    const baru = daftarAnggota.querySelector('.blok-anggota[data-indeks="' + indeks + '"]');
    if (baru) {
      const nama = baru.querySelector('input[name$="[nama]"]');
      if (nama) nama.focus();
    }
  });

  document.getElementById('tambah-hatinya').addEventListener('click', function () {
    const wadah = document.getElementById('daftar-hatinya');
    sisipDariTemplat('templat-hatinya', wadah, wadah.children.length);
    segarkanKosong();
    tandaiKotor();
  });

  document.getElementById('tambah-industri').addEventListener('click', function () {
    const wadah = document.getElementById('daftar-industri');
    sisipDariTemplat('templat-industri', wadah, wadah.children.length);
    segarkanKosong();
    tandaiKotor();
  });

  document.getElementById('tambah-peristiwa').addEventListener('click', function () {
    const wadah = document.getElementById('daftar-peristiwa');
    sisipDariTemplat('templat-peristiwa', wadah, indeksBaru(wadah));
    segarkanNomor();
    segarkanPilihanIbu();
    segarkanKelompokPeristiwa();
    segarkanKosong();
    tandaiKotor();
    perbaruiPetaDanKemajuan();
  });

  formulir.addEventListener('click', function (e) {
    if (e.target.closest('.tombol-hapus-anggota')) {
      const tombol = e.target.closest('.tombol-hapus-anggota');
      const blok = tombol.closest('.blok-anggota');
      const indeks = blok.getAttribute('data-indeks');
      const kegiatan = daftarKegiatan.querySelector('.blok-kegiatan[data-indeks="' + indeks + '"]');
      if (kegiatan) kegiatan.remove();
      blok.remove();
      segarkanNomor();
      segarkanPilihanIbu();
      segarkanKosong();
      tandaiKotor();
      perbaruiPetaDanKemajuan();
    }
    if (e.target.closest('.tombol-hapus-baris')) {
      e.target.closest('.baris-usaha').remove();
      segarkanKosong();
      tandaiKotor();
      perbaruiPetaDanKemajuan();
    }
    if (e.target.closest('.tombol-hapus-peristiwa')) {
      e.target.closest('.baris-peristiwa').remove();
      segarkanNomor();
      segarkanKosong();
      tandaiKotor();
      perbaruiPetaDanKemajuan();
    }
  });

  formulir.addEventListener('input', function (e) {
    if (e.target.name && e.target.name.match(/^anggota\[\d+\]\[nama\]$/)) {
      segarkanPilihanIbu();
    }
    tandaiKotor();
    perbaruiPetaDanKemajuan();
  });

  formulir.addEventListener('change', function (e) {
    if (e.target.name && e.target.name.match(/\[jenis\]$/)) {
      segarkanKelompokPeristiwa();
    }
    tandaiKotor();
    perbaruiPetaDanKemajuan();
  });

  // Tampilkan keadaan pemrosesan pada tombol simpan agar isian tidak terkirim dua kali.
  // Tombol sengaja tidak dinonaktifkan di tengah peristiwa submit: sebagian peramban
  // membatalkan pengiriman formulir bila tombol pengirimnya menjadi nonaktif.
  let sedangKirim = false;
  formulir.addEventListener('submit', function (e) {
    if (sedangKirim) {
      e.preventDefault();
      return;
    }
    sedangKirim = true;
    const tombol = document.getElementById('tombol-simpan');
    if (!tombol) return;
    tombol.setAttribute('data-memproses', 'true');
    tombol.setAttribute('aria-busy', 'true');
    tombol.textContent = 'Menyimpan, mohon tunggu...';
  });

  // Simpan draf otomatis ke server agar isian tidak hilang bila halaman tertutup.
  let kotor = false;
  let pengaturWaktu = null;

  function tandaiKotor() {
    kotor = true;
    if (pengaturWaktu) clearTimeout(pengaturWaktu);
    pengaturWaktu = setTimeout(simpanDraf, 4000);
  }

  function bentukObjek(fd) {
    const akar = {};
    for (const [kunci, nilai] of fd.entries()) {
      const bagian = kunci.replace(/\]/g, '').split('[');
      let simpul = akar;
      for (let i = 0; i < bagian.length - 1; i++) {
        if (typeof simpul[bagian[i]] !== 'object' || simpul[bagian[i]] === null) simpul[bagian[i]] = {};
        simpul = simpul[bagian[i]];
      }
      simpul[bagian[bagian.length - 1]] = nilai;
    }
    return akar;
  }

  function ubahStatusDraf(keadaan, teks) {
    const kotak = document.getElementById('status-draf');
    const isi = document.getElementById('status-draf-teks');
    if (kotak) kotak.setAttribute('data-keadaan', keadaan);
    if (isi) isi.textContent = teks;
  }

  function simpanDraf() {
    if (!kotor) return;
    const fd = new FormData(formulir);
    fd.delete('_token');
    fd.delete('_method');
    const data = bentukObjek(fd);

    fetch('{{ route('keluarga.draf') }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
      },
      body: JSON.stringify(data)
    }).then(function (r) {
      if (!r.ok) throw new Error('gagal');
      return r.json();
    }).then(function (hasil) {
      kotor = false;
      ubahStatusDraf('tersimpan', 'Tersimpan otomatis pukul ' + hasil.tersimpan_pukul + '. Isian aman walaupun halaman ini tertutup.');
    }).catch(function () {
      ubahStatusDraf('gagal', 'Draf belum dapat disimpan. Periksa jaringan ke komputer desa, dan jangan tutup halaman ini dulu.');
    });
  }

  setInterval(simpanDraf, 30000);

  pastikanKegiatan();
  catatKeadaanAwal(formulir);
  segarkanNomor();
  segarkanPilihanIbu();
  segarkanKelompokPeristiwa();
  segarkanKosong();
  perbaruiPetaDanKemajuan();

  @if (($fokus ?? null) === 'h')
    const bagianH = document.getElementById('bagian-h');
    if (bagianH) bagianH.scrollIntoView();
  @endif
})();
</script>
@endpush
