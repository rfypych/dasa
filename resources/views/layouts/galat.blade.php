<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title>{{ $kode ?? '' }} {{ $judul ?? 'Halaman Bermasalah' }} / Pendataan Dasawisma</title>
  <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/tema-lansia.css') }}">
</head>
<body>
  {{-- Halaman galat sengaja dibuat tanpa data desa dan tanpa sesi, karena
       kesalahan bisa terjadi sebelum pengguna masuk atau saat basis data
       sedang bermasalah. --}}
  <a class="lompat-ke-isi" href="#isi-utama">Langsung ke isi halaman</a>

  <div class="pita-instansi">
    <div class="container">
      <div class="isi-pita">
        <span class="instansi-induk">Pendataan Dasawisma</span>
        <span class="instansi-daerah">TP PKK</span>
      </div>
    </div>
  </div>

  <header class="kepala-aplikasi">
    <div class="container">
      <div class="merek">
        <span class="merek-lambang" aria-hidden="true"><x-ikon nama="daun" ukuran="26" /></span>
        <div>
          <div class="nama-aplikasi">Pendataan Dasawisma</div>
          <div class="identitas-desa">Data keluarga PKK desa</div>
        </div>
      </div>
    </div>
  </header>

  <main id="isi-utama" class="container py-4 py-md-5">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-xl-7">
        <div class="kartu">
          <p class="kode-galat mb-1" aria-hidden="true">{{ $kode ?? '' }}</p>
          <h1 class="h2 mb-3">{{ $judul ?? 'Halaman Bermasalah' }}</h1>

          <div class="isi-galat">
            @yield('isi')
          </div>

          <div class="d-flex flex-wrap gap-2 mt-4">
            <a class="btn btn-utama" href="{{ url('/') }}">
              <x-ikon nama="beranda" />
              Kembali ke Beranda
            </a>
            <button type="button" class="btn btn-outline-dark" onclick="history.back()">
              <x-ikon nama="kembali" />
              Kembali ke Halaman Sebelumnya
            </button>
          </div>
        </div>

        <p class="teks-redup text-center mt-3 mb-0">
          Bila halaman ini terus muncul, hubungi Admin Desa dan sebutkan angka
          <strong>{{ $kode ?? 'galat' }}</strong> yang tertera di atas.
        </p>
      </div>
    </div>
  </main>

  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
