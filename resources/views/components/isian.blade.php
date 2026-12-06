@props([
    'nama',
    'label',
    'nilai' => '',
    'bantuan' => null,
    'angka' => false,
    'wajib' => false,
    'jenis' => 'text',
    'autocomplete' => null,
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

  <input
    class="form-control @if ($salah) is-salah @endif"
    id="{{ $id }}"
    name="{{ $nama }}"
    type="{{ $jenis }}"
    value="{{ $nilai }}"
    @if ($angka) inputmode="numeric" @endif
    @if ($wajib) required aria-required="true" @endif
    @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
    @if ($salah) aria-invalid="true" @endif
    @if ($dijelaskan !== '') aria-describedby="{{ $dijelaskan }}" @endif>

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
