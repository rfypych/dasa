@props(['nama', 'label', 'nilai' => '', 'bantuan' => null])

@php
    $id = \App\Support\Medan::id($nama);
    $salah = $errors->first(\App\Support\Medan::kunci($nama));
    $idBantuan = $id . '-bantuan';
    $idSalah = $id . '-salah';
    $dijelaskan = trim(($bantuan ? $idBantuan : '') . ' ' . ($salah ? $idSalah : ''));

    $bagian = ['tgl' => '', 'bln' => '', 'thn' => ''];
    if ($nilai) {
        try {
            $t = \Carbon\Carbon::parse($nilai);
            $bagian = ['tgl' => $t->day, 'bln' => $t->month, 'thn' => $t->year];
        } catch (\Throwable) {
            // Tanggal yang tidak terbaca dibiarkan kosong, bukan menghentikan halaman.
        }
    }

    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
@endphp

<fieldset class="medan-pilihan" id="{{ $id }}" tabindex="-1"
          @if ($dijelaskan !== '') aria-describedby="{{ $dijelaskan }}" @endif>
  <legend class="form-label d-block">{{ $label }}</legend>

  <div class="row g-2">
    <div class="col-4">
      <label class="form-text" for="{{ $id }}-tgl">Tanggal</label>
      <select class="form-select @if ($salah) is-salah @endif" id="{{ $id }}-tgl" name="{{ $nama }}[tgl]"
              @if ($salah) aria-invalid="true" @endif>
        <option value="">-</option>
        @for ($i = 1; $i <= 31; $i++)
          <option value="{{ $i }}" @selected((string) $bagian['tgl'] === (string) $i)>{{ $i }}</option>
        @endfor
      </select>
    </div>

    <div class="col-4">
      <label class="form-text" for="{{ $id }}-bln">Bulan</label>
      <select class="form-select @if ($salah) is-salah @endif" id="{{ $id }}-bln" name="{{ $nama }}[bln]"
              @if ($salah) aria-invalid="true" @endif>
        <option value="">-</option>
        @foreach ($namaBulan as $angka => $namaB)
          <option value="{{ $angka }}" @selected((string) $bagian['bln'] === (string) $angka)>{{ $namaB }}</option>
        @endforeach
      </select>
    </div>

    <div class="col-4">
      <label class="form-text" for="{{ $id }}-thn">Tahun</label>
      <select class="form-select @if ($salah) is-salah @endif" id="{{ $id }}-thn" name="{{ $nama }}[thn]"
              @if ($salah) aria-invalid="true" @endif>
        <option value="">-</option>
        @for ($th = now()->year + 1; $th >= 1930; $th--)
          <option value="{{ $th }}" @selected((string) $bagian['thn'] === (string) $th)>{{ $th }}</option>
        @endfor
      </select>
    </div>
  </div>

  @if ($bantuan)
    <div class="form-text" id="{{ $idBantuan }}">{{ $bantuan }}</div>
  @endif

  @if ($salah)
    <div class="pesan-salah" id="{{ $idSalah }}">
      <x-ikon nama="gagal" />
      <span>{{ $salah }}</span>
    </div>
  @endif
</fieldset>
