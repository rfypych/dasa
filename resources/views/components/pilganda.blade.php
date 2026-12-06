@props([
    'nama',
    'label',
    'pilihan' => [],
    'nilai' => '',
    'bantuan' => null,
    'kosong' => '- Pilih -',
    'wajib' => false,
])

@php
    $id = \App\Support\Medan::id($nama);
    $salah = $errors->first(\App\Support\Medan::kunci($nama));
    $idBantuan = $id . '-bantuan';
    $idSalah = $id . '-salah';
    $dijelaskan = trim(($bantuan ? $idBantuan : '') . ' ' . ($salah ? $idSalah : ''));
@endphp

<div class="mb-3">
  <label class="form-label" for="{{ $id }}">
    {{ $label }}@if ($wajib)<span class="wajib" aria-hidden="true">*</span><span class="visually-hidden"> wajib diisi</span>@endif
  </label>

  <select
    class="form-select @if ($salah) is-salah @endif"
    id="{{ $id }}"
    name="{{ $nama }}"
    @if ($wajib) required aria-required="true" @endif
    @if ($salah) aria-invalid="true" @endif
    @if ($dijelaskan !== '') aria-describedby="{{ $dijelaskan }}" @endif>
    <option value="">{{ $kosong }}</option>
    @foreach ($pilihan as $kunci => $teks)
      @php $nilaiPilihan = is_int($kunci) ? $teks : $kunci; @endphp
      <option value="{{ $nilaiPilihan }}" @selected((string) $nilai === (string) $nilaiPilihan)>{{ $teks }}</option>
    @endforeach
    @if ($nilai && !in_array($nilai, is_array($pilihan) ? array_values($pilihan) : [], true) && !isset($pilihan[$nilai]))
      <option value="{{ $nilai }}" selected>{{ $nilai }}</option>
    @endif
  </select>

  @if ($bantuan)
    <div class="form-text" id="{{ $idBantuan }}">{{ $bantuan }}</div>
  @endif

  @if ($salah)
    <div class="pesan-salah" id="{{ $idSalah }}">
      <x-ikon nama="gagal" />
      <span>{{ $salah }}</span>
    </div>
  @endif
</div>
