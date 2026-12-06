@php
  $a = $a ?? [];
  $v = fn ($kunci) => $a[$kunci] ?? '';
  $iP = fn (string $akhiran) => \App\Support\Medan::id('anggota[' . $i . '][' . $akhiran . ']');
@endphp

<div class="bagian-formulir blok-anggota" data-indeks="{{ $i }}">
  <div class="bagian-kepala">
    <h3>
      Anggota ke-<span class="nomor-anggota">{{ is_numeric($i) ? $i + 1 : '' }}</span>:
      <span class="nama-judul-anggota">{{ $v('nama') ?: 'belum diisi' }}</span>
    </h3>
    <button type="button" class="btn btn-outline-danger btn-kecil tombol-hapus-anggota">
      <x-ikon nama="hapus" />
      Hapus anggota ini
    </button>
  </div>

  <h4 class="judul-kelompok-medan">Identitas</h4>
  <div class="row">
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][nama]'" label="Nama lengkap" :nilai="$v('nama')" wajib autocomplete="off" />
    </div>
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][nik]'" label="NIK" :nilai="$v('nik')" angka
               bantuan="16 angka, boleh dikosongkan bila belum ada. Anak yang belum punya NIK tidak perlu diisi." />
    </div>
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][no_registrasi]'" label="Nomor registrasi" :nilai="$v('no_registrasi')"
               bantuan="Diisi bila warga sudah punya nomor registrasi dari pendataan sebelumnya." />
    </div>
    <div class="col-md-6">
      <x-pilganda :nama="'anggota[' . $i . '][jabatan_pkk]'" label="Jabatan dalam PKK" :pilihan="\App\Support\Pilihan::jabatanPkk()" :nilai="$v('jabatan_pkk')" />
    </div>
    <div class="col-md-6">
      <fieldset class="medan-pilihan">
        <legend class="form-label d-block">Jenis kelamin</legend>
        <div class="btn-group pilihan-besar w-100" role="group" aria-label="Jenis kelamin {{ $v('nama') ?: 'anggota ini' }}">
          <input type="radio" class="btn-check" name="anggota[{{ $i }}][jenis_kelamin]" id="{{ $iP('jenis_kelamin') }}-l" value="L" @checked($v('jenis_kelamin') !== 'P')>
          <label class="btn" for="{{ $iP('jenis_kelamin') }}-l">Laki-laki</label>
          <input type="radio" class="btn-check" name="anggota[{{ $i }}][jenis_kelamin]" id="{{ $iP('jenis_kelamin') }}-p" value="P" @checked($v('jenis_kelamin') === 'P')>
          <label class="btn" for="{{ $iP('jenis_kelamin') }}-p">Perempuan</label>
        </div>
      </fieldset>
    </div>
  </div>

  <h4 class="judul-kelompok-medan">Kelahiran dan status dalam keluarga</h4>
  <div class="row">
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][tempat_lahir]'" label="Tempat lahir" :nilai="$v('tempat_lahir')" />
    </div>
    <div class="col-md-6">
      <x-tanggal :nama="'anggota[' . $i . '][tanggal_lahir]'" label="Tanggal lahir" :nilai="$v('tanggal_lahir')"
                 bantuan="Wajib diisi. Tanggal lahir dipakai menghitung balita, wanita usia subur, dan lanjut usia." />
    </div>
    <div class="col-md-6">
      <x-pilganda :nama="'anggota[' . $i . '][status_perkawinan]'" label="Status perkawinan" :pilihan="\App\Support\Pilihan::statusPerkawinan()" :nilai="$v('status_perkawinan')" />
    </div>
    <div class="col-md-6">
      <x-pilganda :nama="'anggota[' . $i . '][status_dalam_keluarga]'" label="Status dalam keluarga" :pilihan="\App\Support\Pilihan::statusDalamKeluarga()" :nilai="$v('status_dalam_keluarga')"
                  bantuan="Contoh: Kepala Keluarga, Istri, Anak." />
    </div>
    <div class="col-md-6">
      <x-pilganda :nama="'anggota[' . $i . '][agama]'" label="Agama" :pilihan="\App\Support\Pilihan::agama()" :nilai="$v('agama')" />
    </div>
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][alamat]'" label="Alamat" :nilai="$v('alamat')"
               bantuan="Kosongkan bila alamatnya sama dengan alamat keluarga." />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][berkebutuhan_khusus]'" label="Berkebutuhan khusus (disabilitas)" :nilai="$a['berkebutuhan_khusus'] ?? null"
                  bantuan="Pilih Ya bila anggota ini memiliki disabilitas atau kebutuhan khusus." />
    </div>
  </div>

  <h4 class="judul-kelompok-medan">Pendidikan dan pekerjaan</h4>
  <div class="row">
    <div class="col-md-6">
      <x-pilganda :nama="'anggota[' . $i . '][pendidikan]'" label="Pendidikan terakhir" :pilihan="\App\Support\Pilihan::pendidikan()" :nilai="$v('pendidikan')" />
    </div>
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][pekerjaan]'" label="Pekerjaan" :nilai="$v('pekerjaan')"
               bantuan="Contoh: petani, pedagang, ibu rumah tangga, pelajar." />
    </div>
  </div>

  <h4 class="judul-kelompok-medan">Program PKK yang diikuti</h4>
  <div class="row">
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][akseptor_kb]'" label="Akseptor KB" :nilai="$a['akseptor_kb'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-pilganda :nama="'anggota[' . $i . '][jenis_kb]'" label="Jenis KB yang dipakai" :pilihan="\App\Support\Pilihan::jenisKb()" :nilai="$v('jenis_kb')" />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_posyandu]'" label="Mengikuti Posyandu" :nilai="$a['ikut_posyandu'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][frekuensi_posyandu]'" label="Frekuensi ke Posyandu" :nilai="$v('frekuensi_posyandu')"
               bantuan="Contoh: setiap bulan, atau 6 kali setahun." />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_bkb]'" label="Mengikuti Bina Keluarga Balita" :nilai="$a['ikut_bkb'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][punya_tabungan]'" label="Mempunyai tabungan" :nilai="$a['punya_tabungan'] ?? null"
                  bantuan="Tabungan tidak harus uang di bank. Ternak, tanaman keras, dan tanah juga dihitung." />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_kelompok_belajar]'" label="Mengikuti kelompok belajar" :nilai="$a['ikut_kelompok_belajar'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][jenis_kelompok_belajar]'" label="Jenis kelompok belajar" :nilai="$v('jenis_kelompok_belajar')"
               bantuan="Contoh: Paket A, Paket B, Paket C, atau KF." />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_paud]'" label="Mengikuti PAUD atau sejenisnya" :nilai="$a['ikut_paud'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_koperasi]'" label="Mengikuti kegiatan koperasi" :nilai="$a['ikut_koperasi'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-isian :nama="'anggota[' . $i . '][jenis_koperasi]'" label="Jenis koperasi" :nilai="$v('jenis_koperasi')" />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_pangan]'" label="Mengikuti kegiatan Pangan" :nilai="$a['ikut_pangan'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_sandang]'" label="Mengikuti kegiatan Sandang" :nilai="$a['ikut_sandang'] ?? null" />
    </div>
    <div class="col-md-6">
      <x-ya-tidak :nama="'anggota[' . $i . '][ikut_perencanaan_sehat]'" label="Mengikuti kegiatan Perencanaan Sehat" :nilai="$a['ikut_perencanaan_sehat'] ?? null" />
    </div>
  </div>
</div>
