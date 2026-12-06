@php
  $h = $h ?? [];
  $jenis = $jenis ?? 'hatinya';
  $daftarKategori = $jenis === 'hatinya'
      ? \App\Support\Pilihan::kategoriHatinya()
      : \App\Support\Pilihan::kategoriIndustri();
  $contoh = $jenis === 'hatinya'
      ? 'Contoh: cabai, bayam, ayam kampung.'
      : 'Contoh: keripik singkong, anyaman bambu.';
@endphp

<div class="baris-usaha" data-jenis="{{ $jenis }}">
  <x-pilganda :nama="$jenis . '[' . $i . '][kategori]'" label="Kategori" :pilihan="$daftarKategori" :nilai="$h['kategori'] ?? ''" />
  <x-isian :nama="$jenis . '[' . $i . '][komoditi]'" label="Komoditi" :nilai="$h['komoditi'] ?? ''" :bantuan="$contoh" />
  <x-isian :nama="$jenis . '[' . $i . '][jumlah]'" label="Jumlah atau volume" :nilai="$h['jumlah'] ?? ''"
           bantuan="Contoh: 10 polibag, 100 ekor, 20 bungkus." />
  <div class="baris-usaha-aksi">
    <button type="button" class="btn btn-outline-danger btn-kecil tombol-hapus-baris">
      <x-ikon nama="hapus" />
      Hapus baris
    </button>
  </div>
</div>
