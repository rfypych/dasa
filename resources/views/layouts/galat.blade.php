<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <meta name="robots" content="noindex">
  <title>{{ $kode ?? '' }} {{ $judul ?? 'Halaman Bermasalah' }} &middot; DASA</title>
  <link rel="icon" href="{{ asset('images/dasa-ikon.svg') }}" type="image/svg+xml">
  <link rel="stylesheet" href="{{ asset('css/dasa-status.css') }}?v={{ @filemtime(public_path('css/dasa-status.css')) }}">
</head>
<body>
  {{-- Halaman galat sengaja tanpa data desa dan tanpa sesi, karena kesalahan
       bisa terjadi sebelum pengguna masuk atau saat basis data bermasalah. --}}
  <a class="lompat" href="#isi-utama">Langsung ke isi halaman</a>

  <header class="pita">
    <div class="pita-isi">
      <img class="pita-ikon" src="{{ asset('images/dasa-ikon.svg') }}" alt="" width="32" height="32">
      <span class="pita-merek">DASA</span>
      <span class="pita-sub">Pendataan Dasawisma</span>
    </div>
  </header>

  <main id="isi-utama" class="halaman">
    <section class="kartu" aria-labelledby="judul-galat">
      @hasSection('lencana')
        <p class="lencana">@yield('lencana')</p>
      @endif

      @if (! empty($kode))
        <p class="kode" aria-hidden="true">{{ $kode }}</p>
      @endif

      <h1 id="judul-galat">{{ $judul ?? 'Halaman Bermasalah' }}</h1>

      <div class="isi">
        @yield('isi')
      </div>

      <div class="aksi">
        @hasSection('aksi')
          @yield('aksi')
        @else
          <a class="tombol tombol-utama" href="{{ url('/admin') }}">
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
              <path d="M3.75 9.375 10 3.75l6.25 5.625" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
              <path d="M5.625 10.625v4.375a.625.625 0 0 0 .625.625h7.5a.625.625 0 0 0 .625-.625v-4.375" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Kembali ke Beranda
          </a>
          <button type="button" class="tombol tombol-kedua" onclick="history.back()">
            <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
              <path d="M16.25 10H3.75M8.75 5 3.75 10l5 5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Kembali ke Halaman Sebelumnya
          </button>
        @endif
      </div>

      <p class="bantuan">
        Bila halaman ini terus muncul, hubungi Admin Desa dan sebutkan angka
        <strong>{{ $kode ?? 'galat' }}</strong> yang tertera di atas.
      </p>
    </section>
  </main>
</body>
</html>
