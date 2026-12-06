<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="color-scheme" content="light">
  <meta name="description" content="Aplikasi pendataan keluarga Dasawisma TP PKK desa. Satu formulir terpadu menjadi seluruh sheet workbook resmi dan rekap berjenjang.">
  <title>{{ $judul ?? 'Pendataan Dasawisma' }} / {{ \App\Models\Pengaturan::ambil('nama_aplikasi', 'Pendataan Dasawisma') }}</title>
  <link rel="preload" href="{{ asset('fonts/atkinson-hyperlegible-400.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="{{ asset('fonts/atkinson-hyperlegible-700.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
  <link rel="stylesheet" href="{{ asset('css/tema-lansia.css') }}">
</head>
<body>
  <a class="lompat-ke-isi" href="#isi-utama">Langsung ke isi halaman</a>

  @php
    $namaDesa = \App\Models\Pengaturan::ambil('nama_desa', '');
    $kecamatan = \App\Models\Pengaturan::ambil('kecamatan');
    $kabupaten = \App\Models\Pengaturan::ambil('kabupaten');
    $instansiInduk = $kabupaten
        ? 'Pemerintah Kabupaten ' . $kabupaten
        : ($namaDesa !== '' ? 'Pemerintah Desa ' . $namaDesa : 'Pendataan Dasawisma');
    $instansiLengkap = collect([
        $namaDesa !== '' ? 'Pemerintah Desa ' . $namaDesa : null,
        $kecamatan ? 'Kecamatan ' . $kecamatan : null,
        $kabupaten ? 'Kabupaten ' . $kabupaten : null,
    ])->filter()->implode(' · ');
  @endphp

  <div class="pita-instansi">
    <div class="container">
      <div class="isi-pita">
        <span class="instansi-induk">{{ $instansiInduk }}</span>
        <span class="instansi-daerah">
          @if ($kecamatan)<span class="instansi-kecamatan">Kecamatan {{ $kecamatan }} · </span>@endif
          @if ($namaDesa !== '')Desa {{ $namaDesa }}@endif
        </span>
      </div>
    </div>
  </div>

  <header class="kepala-aplikasi">
    <div class="container">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="merek">
          <span class="merek-lambang" aria-hidden="true"><x-ikon nama="daun" ukuran="26" /></span>
          <div>
            <div class="nama-aplikasi">{{ \App\Models\Pengaturan::ambil('nama_aplikasi', 'Pendataan Dasawisma') }}</div>
            <div class="identitas-desa">Dasawisma TP PKK</div>
          </div>
        </div>

        @auth
          <div class="d-flex align-items-center gap-3">
            <div class="identitas-pengguna">
              <div class="nama-pengguna">{{ auth()->user()->name }}</div>
              @php($peran = \App\Models\User::PERAN[auth()->user()->peran] ?? auth()->user()->peran)
              @if ($peran && $peran !== auth()->user()->name)
                <div class="peran-pengguna">{{ $peran }}</div>
              @endif
            </div>
            <form method="POST" action="{{ route('keluar') }}" class="m-0">
              @csrf
              <button type="submit" class="btn btn-light">
                <x-ikon nama="keluar" />
                Keluar
              </button>
            </form>
          </div>
        @endauth
      </div>
    </div>
  </header>

  @auth
    <nav class="navigasi-utama" aria-label="Navigasi utama">
      <div class="container">
        <div class="isi-nav">
          <div class="kelompok-nav">
            <a class="tautan-nav" href="{{ route('beranda') }}" @if (request()->routeIs('beranda')) aria-current="page" @endif>
              Beranda
            </a>
          </div>

          <div class="kelompok-nav">
            <span class="judul-kelompok-nav">Pendataan</span>
            <a class="tautan-nav" href="{{ route('keluarga.index') }}" @if (request()->routeIs('keluarga.index', 'keluarga.show')) aria-current="page" @endif>
              {{ auth()->user()->adalahKader() ? 'Keluarga Saya' : 'Semua Keluarga' }}
            </a>
            <a class="tautan-nav tautan-nav-utama" href="{{ route('keluarga.create') }}" @if (request()->routeIs('keluarga.create', 'keluarga.edit', 'keluarga.draf')) aria-current="page" @endif>
              Tambah Keluarga
            </a>
            <a class="tautan-nav" href="{{ route('peristiwa.index') }}" @if (request()->routeIs('peristiwa.*')) aria-current="page" @endif>
              Catat Peristiwa
            </a>
          </div>

          <div class="kelompok-nav">
            <span class="judul-kelompok-nav">Laporan</span>
            <a class="tautan-nav" href="{{ route('rekap.index') }}" @if (request()->routeIs('rekap.*')) aria-current="page" @endif>
              Rekap
            </a>
            @if (auth()->user()->adalahPengurus())
              <a class="tautan-nav" href="{{ route('ekspor.index') }}" @if (request()->routeIs('ekspor.*')) aria-current="page" @endif>
                Unduh Excel
              </a>
            @endif
          </div>

          @if (auth()->user()->adalahAdmin())
            <div class="kelompok-nav">
              <span class="judul-kelompok-nav">Pengelolaan</span>
              <a class="tautan-nav" href="{{ route('wilayah.index') }}" @if (request()->routeIs('wilayah.*')) aria-current="page" @endif>
                Wilayah
              </a>
              <a class="tautan-nav" href="{{ route('pengguna.index') }}" @if (request()->routeIs('pengguna.*')) aria-current="page" @endif>
                Pengguna
              </a>
              <a class="tautan-nav" href="{{ route('pengaturan.index') }}" @if (request()->routeIs('pengaturan.*')) aria-current="page" @endif>
                Pengaturan
              </a>
            </div>
          @endif
        </div>
      </div>
    </nav>
  @endauth

  <main class="container py-4" id="isi-utama" tabindex="-1">
    @if (session('berhasil'))
      <div class="alert alert-success" role="status">
        <x-ikon nama="berhasil" />
        <div>{{ session('berhasil') }}</div>
      </div>
    @endif

    @if (session('gagal'))
      <div class="alert alert-danger" role="alert">
        <x-ikon nama="gagal" />
        <div>{{ session('gagal') }}</div>
      </div>
    @endif

    @yield('isi')
  </main>

  <footer class="container pb-4">
    <hr>
    <p class="mb-1 teks-redup">{{ $instansiLengkap }}</p>
    <p class="mb-0 teks-redup">
      Aplikasi Pendataan Dasawisma TP PKK. Data tersimpan di komputer desa dan tidak dikirim ke internet.
      © {{ date('Y') }} Pemerintah Desa {{ $namaDesa }}.
    </p>
  </footer>

  <button type="button" class="ke-atas" id="ke-atas" hidden aria-label="Kembali ke atas halaman">
    <x-ikon nama="ke-atas" ukuran="26" />
  </button>

  <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
  <script>
    (function () {
      // Tombol kembali ke atas muncul setelah halaman digulir cukup jauh.
      const keAtas = document.getElementById('ke-atas');
      if (keAtas) {
        const periksa = function () {
          keAtas.hidden = window.scrollY < 600;
        };
        window.addEventListener('scroll', periksa, { passive: true });
        periksa();
        keAtas.addEventListener('click', function () {
          window.scrollTo(0, 0);
          const isi = document.getElementById('isi-utama');
          if (isi) isi.focus({ preventScroll: true });
        });
      }

      // Strip navigasi dan peta bagian dapat digeser di layar sempit. Selama
      // masih ada tujuan di luar layar, tepi kanannya diredupkan sebagai
      // penanda bahwa strip belum habis.
      document.querySelectorAll('.isi-nav, .isi-peta').forEach(function (strip) {
        const periksaSisa = function () {
          const sisa = strip.scrollWidth - strip.clientWidth - strip.scrollLeft;
          strip.classList.toggle('ada-lagi', sisa > 8);
        };
        strip.addEventListener('scroll', periksaSisa, { passive: true });
        window.addEventListener('resize', periksaSisa);
        periksaSisa();
      });

      // Ringkasan kesalahan langsung dibacakan dan difokuskan sesudah formulir
      // ditolak, tanpa perlu pengguna mencari-cari pesannya sendiri.
      const ringkasan = document.getElementById('ringkasan-kesalahan');
      if (ringkasan) {
        ringkasan.focus({ preventScroll: false });
      }

      // Tautan ringkasan kesalahan hanya aktif bila medan tujuannya ada.
      // Kesalahan tingkat kelompok (misalnya "anggota") tidak punya medan,
      // jadi tautannya dilepas agar tidak melompat tanpa tujuan.
      document.querySelectorAll('#ringkasan-kesalahan a[data-sasaran]').forEach(function (tautan) {
        if (!document.getElementById(tautan.getAttribute('data-sasaran'))) {
          tautan.removeAttribute('href');
          tautan.classList.add('teks-redup');
        }
      });
    })();
  </script>
  @stack('skrip')
</body>
</html>
