@props(['ikon' => 'info'])

<div class="keadaan-kosong">
  <span class="lambang" aria-hidden="true"><x-ikon :nama="$ikon" ukuran="28" /></span>
  <div>{{ $slot }}</div>
</div>
