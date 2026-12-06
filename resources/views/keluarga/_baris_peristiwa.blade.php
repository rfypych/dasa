@php
  $p = $p ?? [];
  $v = fn ($kunci) => $p[$kunci] ?? '';
  $idIbu = \App\Support\Medan::id('peristiwa[' . $i . '][anggota_indeks]');
@endphp

<div class="bagian-formulir baris-peristiwa" data-indeks="{{ $i }}">
  <div class="bagian-kepala">
    <h3>Peristiwa ke-<span class="nomor-peristiwa">{{ is_numeric($i) ? $i + 1 : '' }}</span></h3>
    <button type="button" class="btn btn-outline-danger btn-kecil tombol-hapus-peristiwa">
      <x-ikon nama="hapus" />
      Hapus peristiwa ini
    </button>
  </div>

  <div class="row">
    <div class="col-md-6">
      <x-pilganda :nama="'peristiwa[' . $i . '][jenis]'" label="Jenis peristiwa" :pilihan="\App\Models\Peristiwa::JENIS" :nilai="$v('jenis')" />
    </div>
    <div class="col-md-6">
      <label class="form-label" for="{{ $idIbu }}">Ibu yang bersangkutan</label>
      <select class="form-select pilihan-ibu" id="{{ $idIbu }}" name="peristiwa[{{ $i }}][anggota_indeks]"
              data-terpilih="{{ $v('anggota_indeks') }}" aria-describedby="{{ $idIbu }}-bantuan">
        <option value="">- Pilih nama ibu -</option>
      </select>
      <div class="form-text" id="{{ $idIbu }}-bantuan">
        Pilih untuk peristiwa kehamilan, kelahiran, dan kematian ibu. Untuk kematian bayi atau balita, isi nama yang meninggal di bawah.
      </div>
    </div>
    <div class="col-md-6">
      <x-tanggal :nama="'peristiwa[' . $i . '][tanggal]'" label="Tanggal peristiwa" :nilai="$v('tanggal')" />
    </div>
  </div>

  <div class="kelompok-peristiwa" data-kelompok-peristiwa="kelahiran">
    <h4 class="judul-kelompok-medan">Bila peristiwanya kelahiran</h4>
    <div class="row">
      <div class="col-md-6">
        <x-isian :nama="'peristiwa[' . $i . '][nama_bayi]'" label="Nama bayi" :nilai="$v('nama_bayi')" />
      </div>
      <div class="col-md-6">
        <x-pilganda :nama="'peristiwa[' . $i . '][jenis_kelamin_bayi]'" label="Jenis kelamin bayi" :pilihan="['L' => 'Laki-laki', 'P' => 'Perempuan']" :nilai="$v('jenis_kelamin_bayi')" />
      </div>
      <div class="col-md-6">
        <x-ya-tidak :nama="'peristiwa[' . $i . '][akte_kelahiran]'" label="Bayi sudah mempunyai akte kelahiran" :nilai="$p['akte_kelahiran'] ?? null" />
      </div>
    </div>
  </div>

  <div class="kelompok-peristiwa" data-kelompok-peristiwa="kematian">
    <h4 class="judul-kelompok-medan">Bila peristiwanya kematian</h4>
    <div class="row">
      <div class="col-md-6">
        <x-isian :nama="'peristiwa[' . $i . '][nama_meninggal]'" label="Nama yang meninggal" :nilai="$v('nama_meninggal')" />
      </div>
      <div class="col-md-6">
        <x-pilganda :nama="'peristiwa[' . $i . '][status_meninggal]'" label="Status yang meninggal" :pilihan="\App\Support\Pilihan::statusMeninggal()" :nilai="$v('status_meninggal')" />
      </div>
      <div class="col-md-6">
        <x-pilganda :nama="'peristiwa[' . $i . '][jenis_kelamin_meninggal]'" label="Jenis kelamin yang meninggal" :pilihan="['L' => 'Laki-laki', 'P' => 'Perempuan']" :nilai="$v('jenis_kelamin_meninggal')" />
      </div>
      <div class="col-md-6">
        <x-isian :nama="'peristiwa[' . $i . '][sebab_meninggal]'" label="Sebab meninggal" :nilai="$v('sebab_meninggal')" />
      </div>
    </div>
  </div>

  <x-isian :nama="'peristiwa[' . $i . '][keterangan]'" label="Keterangan tambahan" :nilai="$v('keterangan')" />
</div>
