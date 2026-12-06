@props(['label', 'nilai', 'ikon' => 'rekap', 'satuan' => null, 'nada' => null, 'tautan' => null])

<div class="kartu-angka @if ($nada) is-{{ $nada }} @endif">
  <div>
    <div class="angka">
      {{ $nilai }}@if ($satuan)<span class="satuan"> {{ $satuan }}</span>@endif
    </div>
    <div class="keterangan">
      @if ($tautan)
        <a href="{{ $tautan }}">{{ $label }}</a>
      @else
        {{ $label }}
      @endif
    </div>
  </div>
</div>
