@props(['nama', 'label', 'nilai' => null, 'bantuan' => null])

@php
    $id = \App\Support\Medan::id($nama);
    $salah = $errors->first(\App\Support\Medan::kunci($nama));
    $idBantuan = $id . '-bantuan';
    $idSalah = $id . '-salah';
    $dijelaskan = trim(($bantuan ? $idBantuan : '') . ' ' . ($salah ? $idSalah : ''));
    $ya = $nilai === true || $nilai === 1 || $nilai === '1';
    $tidak = $nilai === false || $nilai === 0 || $nilai === '0';
@endphp

<fieldset class="medan-pilihan" id="{{ $id }}" tabindex="-1"
          @if ($dijelaskan !== '') aria-describedby="{{ $dijelaskan }}" @endif>
  <legend class="form-label d-block">{{ $label }}</legend>

  <div class="btn-group pilihan-besar w-100" role="group" aria-label="{{ $label }}">
    <input type="radio" class="btn-check" name="{{ $nama }}" id="{{ $id }}-ya" value="1"
           @checked($ya) @if ($salah) aria-invalid="true" @endif>
    <label class="btn" for="{{ $id }}-ya">Ya</label>

    <input type="radio" class="btn-check" name="{{ $nama }}" id="{{ $id }}-tidak" value="0"
           @checked($tidak) @if ($salah) aria-invalid="true" @endif>
    <label class="btn" for="{{ $id }}-tidak">Tidak</label>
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
