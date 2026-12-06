@props(['nama' => 'info', 'ukuran' => 20])

{{-- Ikon hiasan. Makna selalu dibawa teks di sebelahnya. --}}
<svg {{ $attributes }} width="{{ $ukuran }}" height="{{ $ukuran }}" viewBox="0 0 24 24"
     fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
     stroke-linejoin="round" aria-hidden="true" focusable="false">
  {!! \App\Support\Ikon::jalur($nama) !!}
</svg>
