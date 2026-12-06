@extends('layouts.app')

@section('isi')
  <h1 class="mb-1">Pengguna dan Akun Masuk</h1>
  <p class="teks-redup mb-4">
    Akun hanya dibuat oleh Admin Desa. Kader terikat pada satu kelompok Dasawisma dan hanya melihat keluarga
    kelompoknya. Lupa kata sandi ditangani di sini dengan mengisi kata sandi baru pada akun yang bersangkutan.
  </p>

  <section class="kartu mb-4">
    <div class="bagian-kepala">
      <h2 class="h3">Daftar akun</h2>
      <span class="teks-redup">{{ $pengguna->count() }} akun</span>
    </div>

    <div class="daftar-akun">
      @foreach ($pengguna as $p)
        <article class="akun">
          <div class="akun-kepala">
            <div>
              <h3 class="h4 mb-1">
                {{ $p->name }}
                @if ($p->id === auth()->id())
                  <x-lencana nada="berhasil">akun Anda</x-lencana>
                @endif
              </h3>
              <p class="teks-redup mb-0">
                Nama pengguna: <strong>{{ $p->username }}</strong> &middot;
                Peran: <strong>{{ \App\Models\User::PERAN[$p->peran] ?? $p->peran }}</strong> &middot;
                Dasawisma: {{ $p->dasawisma?->namaLengkap() ?? '-' }}
              </p>
            </div>

            @if ($p->id !== auth()->id())
              <form method="POST" action="{{ route('pengguna.destroy', $p) }}" class="m-0"
                    onsubmit="return confirm('Hapus akun {{ $p->name }}? Akun yang dihapus tidak dapat masuk lagi.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-kecil">
                  <x-ikon nama="hapus" />
                  Hapus akun
                </button>
              </form>
            @endif
          </div>

          <details class="rincian">
            <summary>Ubah nama, peran, kelompok, atau kata sandi</summary>

            <form method="POST" action="{{ route('pengguna.update', $p) }}" class="mt-3">
              @csrf
              @method('PUT')

              @php $awalan = 'ubah-' . $p->id; @endphp

              <div class="row">
                <div class="col-md-6">
                  <label class="form-label" for="{{ $awalan }}-name">Nama lengkap</label>
                  <input class="form-control" id="{{ $awalan }}-name" name="name" type="text"
                         value="{{ $p->name }}" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="{{ $awalan }}-peran">Peran</label>
                  <select class="form-select" id="{{ $awalan }}-peran" name="peran" required>
                    @foreach (\App\Models\User::PERAN as $kode => $label)
                      <option value="{{ $kode }}" @selected($p->peran === $kode)>{{ $label }}</option>
                    @endforeach
                  </select>
                  <div class="form-text">Kader hanya melihat keluarga pada kelompoknya.</div>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="{{ $awalan }}-dasawisma">Kelompok Dasawisma (khusus kader)</label>
                  <select class="form-select" id="{{ $awalan }}-dasawisma" name="dasawisma_id">
                    <option value="">- Bukan kader -</option>
                    @foreach ($dasawisma as $d)
                      <option value="{{ $d->id }}" @selected($p->dasawisma_id === $d->id)>{{ $d->namaLengkap() }}</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label" for="{{ $awalan }}-sandi">Kata sandi baru</label>
                  <input class="form-control" id="{{ $awalan }}-sandi" name="password_baru" type="password"
                         autocomplete="new-password">
                  <div class="form-text">Kosongkan bila kata sandi tidak diganti. Sedikitnya 6 huruf atau angka.</div>
                </div>
              </div>

              <button type="submit" class="btn btn-utama btn-kecil">
                <x-ikon nama="simpan" />
                Simpan perubahan akun ini
              </button>
            </form>
          </details>
        </article>
      @endforeach
    </div>
  </section>

  <section class="kartu">
    <h2 class="h3 mb-2">Tambah pengguna</h2>
    <p class="petunjuk-bagian">Buat akun baru untuk kader, pengurus, atau admin desa.</p>

    <form method="POST" action="{{ route('pengguna.store') }}">
      @csrf
      <div class="row">
        <div class="col-md-6">
          <x-isian nama="name" label="Nama lengkap" :nilai="old('name')" wajib />
        </div>
        <div class="col-md-6">
          <x-isian nama="username" label="Nama pengguna untuk masuk" :nilai="old('username')" wajib
                   bantuan="Gunakan nama pendek yang mudah diingat, tanpa spasi. Contoh: kader.melati"
                   autocomplete="off" />
        </div>
        <div class="col-md-6">
          <x-isian nama="password" label="Kata sandi awal" jenis="password" wajib
                   bantuan="Sedikitnya 6 huruf atau angka. Sampaikan langsung kepada pemilik akun."
                   autocomplete="new-password" />
        </div>
        <div class="col-md-6">
          <x-pilganda nama="peran" label="Peran" :pilihan="\App\Models\User::PERAN" :nilai="old('peran', 'KADER')" wajib />
        </div>
        <div class="col-md-6">
          <label class="form-label" for="dasawisma_id">Kelompok Dasawisma (khusus kader)</label>
          <select class="form-select" id="dasawisma_id" name="dasawisma_id">
            <option value="">- Pilih kelompok -</option>
            @foreach ($dasawisma as $d)
              <option value="{{ $d->id }}" @selected((string) old('dasawisma_id') === (string) $d->id)>{{ $d->namaLengkap() }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <button type="submit" class="btn btn-utama">
        <x-ikon nama="tambah-orang" />
        Tambah Pengguna
      </button>
    </form>
  </section>
@endsection
