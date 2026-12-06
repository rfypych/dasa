@extends('layouts.app')

@section('isi')
  <div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
      <div class="kartu">
        <h1 class="h2 mb-2">Masuk ke Aplikasi</h1>
        <p class="teks-redup">
          Isi nama pengguna dan kata sandi yang diberikan Admin Desa.
          Bila lupa kata sandi, minta Admin Desa menggantinya untuk Anda.
        </p>

        <form method="POST" action="{{ route('masuk.proses') }}">
          @csrf

          <div class="mb-3">
            <label class="form-label" for="username">
              Nama pengguna
              <span class="wajib" aria-hidden="true">*</span>
              <span class="visually-hidden">wajib diisi</span>
            </label>
            <input class="form-control @error('username') is-salah @enderror"
                   id="username" name="username" type="text" value="{{ old('username') }}"
                   autocomplete="username" required aria-required="true" autofocus
                   @error('username') aria-invalid="true" aria-describedby="username-salah" @enderror>
            @error('username')
              <div class="pesan-salah" id="username-salah">
                <x-ikon nama="gagal" />
                <span>{{ $message }}</span>
              </div>
            @enderror
          </div>

          <div class="mb-3">
            <label class="form-label" for="password">
              Kata sandi
              <span class="wajib" aria-hidden="true">*</span>
              <span class="visually-hidden">wajib diisi</span>
            </label>
            <input class="form-control @error('password') is-salah @enderror"
                   id="password" name="password" type="password"
                   autocomplete="current-password" required aria-required="true"
                   @error('password') aria-invalid="true" aria-describedby="password-salah" @enderror>

            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" id="lihat-sandi" data-sandara="password">
              <label class="form-check-label" for="lihat-sandi">Perlihatkan kata sandi</label>
            </div>

            @error('password')
              <div class="pesan-salah" id="password-salah">
                <x-ikon nama="gagal" />
                <span>{{ $message }}</span>
              </div>
            @enderror
          </div>

          <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="ingat" id="ingat" value="1" @checked(old('ingat'))>
            <label class="form-check-label" for="ingat">Ingat saya di perangkat ini</label>
          </div>

          <button type="submit" class="btn btn-utama w-100">
            <x-ikon nama="masuk" />
            Masuk
          </button>
        </form>
      </div>

      <p class="teks-redup text-center mt-3 mb-0">
        Aplikasi ini berjalan di komputer desa dan tidak mengirim data ke internet.
      </p>
    </div>
  </div>
@endsection

@push('skrip')
<script>
(function () {
  // Tombol "Perlihatkan kata sandi" membantu kader memeriksa ketikan.
  document.querySelectorAll('[data-sandara]').forEach(function (kotak) {
    kotak.addEventListener('change', function () {
      var medan = document.getElementById(kotak.getAttribute('data-sandara'));
      if (medan) medan.type = kotak.checked ? 'text' : 'password';
    });
  });
})();
</script>
@endpush
