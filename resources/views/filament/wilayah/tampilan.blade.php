@php
    use Filament\Support\Icons\Heroicon;
@endphp

<div class="tampilan-baris">
    <div class="tampilan-segmen" role="group" aria-label="Cara menampilkan wilayah">
        <button
            type="button"
            class="tampilan-tombol @if ($tampilan === 'bagan') tampilan-tombol--aktif @endif"
            wire:click="tampilkanBagan"
            wire:loading.attr="disabled"
            wire:target="tampilkanBagan"
            aria-pressed="{{ $tampilan === 'bagan' ? 'true' : 'false' }}"
        >
            <x-filament::icon :icon="Heroicon::OutlinedMap" class="tampilan-ikon" />
            <span>Bagan Struktur</span>
        </button>

        <button
            type="button"
            class="tampilan-tombol @if ($tampilan === 'daftar') tampilan-tombol--aktif @endif"
            wire:click="tampilkanDaftar"
            wire:loading.attr="disabled"
            wire:target="tampilkanDaftar"
            aria-pressed="{{ $tampilan === 'daftar' ? 'true' : 'false' }}"
        >
            <x-filament::icon :icon="Heroicon::OutlinedListBullet" class="tampilan-ikon" />
            <span>Daftar</span>
        </button>
    </div>

    <p class="tampilan-keterangan">
        @if ($tampilan === 'bagan')
            Buka cabang untuk memeriksa turunannya. Cabang yang belum punya turunan ditandai kuning.
        @elseif ($bolehSusun)
            Cari nama wilayah, saring jenjang, atau ubah satu baris. Pindah ke <strong>Bagan Struktur</strong> untuk melihat susunannya.
        @else
            Cari nama wilayah atau saring jenjang. Pindah ke <strong>Bagan Struktur</strong> untuk melihat susunannya.
        @endif
    </p>
</div>
