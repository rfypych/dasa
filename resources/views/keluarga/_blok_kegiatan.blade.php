@php
  $a = $a ?? [];
  $kegiatanTersimpan = $a['kegiatan'] ?? [];
@endphp

<div class="blok-kegiatan mb-4" data-indeks="{{ $i }}">
  <h3 class="judul-kegiatan">
    Kegiatan <span class="nama-kegiatan-anggota">{{ $a['nama'] ?? '' }}</span>
  </h3>
  <p class="petunjuk-bagian teks-kecil">Jawaban Tidak sudah terpilih. Ubah menjadi Ya bila anggota ini mengikuti kegiatan tersebut, lalu tuliskan jenis kegiatannya bila ada. Kegiatan yang tidak diikuti cukup dibiarkan Tidak.</p>

  @foreach (\App\Models\Anggota::KEGIATAN as $namaKegiatan)
    @php $keg = $kegiatanTersimpan[$namaKegiatan] ?? ['ikut' => 0, 'keterangan' => '']; @endphp
    <div class="baris-kegiatan">
      <x-ya-tidak
        :nama="'anggota[' . $i . '][kegiatan][' . $namaKegiatan . '][ikut]'"
        :label="$namaKegiatan"
        :nilai="($keg['ikut'] ?? 0) ? true : false" />
      <x-isian
        :nama="'anggota[' . $i . '][kegiatan][' . $namaKegiatan . '][keterangan]'"
        label="Keterangan jenis kegiatan"
        :nilai="$keg['keterangan'] ?? ''"
        bantuan="Boleh dikosongkan." />
    </div>
  @endforeach
</div>
