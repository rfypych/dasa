@php
    use Filament\Support\Icons\Heroicon;

    $peran = auth()->user()?->peran ?? 'KADER';
    $rute = \App\Support\Panduan::rutePanel();
    $panduan = \App\Support\Panduan::untuk($rute, $peran);
    $kunciSambutan = \App\Support\Panduan::onboardingUntuk($peran)['kunci'];
    $langkah = $panduan['langkah_interaktif'] ?? [];
@endphp

@if ($panduan)
    <div class="panduan-ctn">
        <x-filament::modal
            id="panduan-halaman"
            width="lg"
            :icon="Heroicon::OutlinedQuestionMarkCircle"
            icon-color="gray"
        >
            <x-slot name="trigger">
                <button type="button" class="wisma-hint-trigger">
                    <x-wisma ukuran="20" keadaan="idle" />
                    <span>Panduan</span>
                </button>
            </x-slot>

            <x-slot name="heading">
                {{ $panduan['judul'] }}
            </x-slot>

            <div class="panduan-isi">
                <ol class="panduan-daftar">
                    @foreach ($panduan['butir'] as $nomor => $butir)
                        <li>
                            <span class="panduan-nomor" aria-hidden="true">{{ $nomor + 1 }}</span>
                            <span>{{ $butir }}</span>
                        </li>
                    @endforeach
                </ol>

                <p class="panduan-catatan">
                    Wisma dapat menunjukkan letak tombol dan bagian layar yang dimaksud, satu per satu.
                </p>
            </div>

            <x-slot name="footer">
                <x-filament::button
                    color="gray"
                    x-on:click="$dispatch('close-modal', { id: 'panduan-halaman' })"
                    data-wisma-sambutan="{{ $kunciSambutan }}"
                >
                    Lihat sambutan awal
                </x-filament::button>

                <x-filament::button
                    x-on:click="$dispatch('close-modal', { id: 'panduan-halaman' })"
                    data-wisma-tunjukkan
                >
                    Tunjukkan di layar
                </x-filament::button>
            </x-slot>
        </x-filament::modal>
    </div>

    <template id="wisma-inline-svg-template">
        <x-wisma ukuran="44" keadaan="idle" />
    </template>

    {{-- Data langkah disimpan sebagai JSON, bukan di dalam atribut x-on:click,
         supaya tanda kutip pada teks Indonesia tidak mematahkan JavaScript. --}}
    <script type="application/json" id="wisma-langkah-data">{!! json_encode([
        'langkah' => $langkah,
        'peran' => $peran,
        'kunci' => $kunciSambutan,
        'halaman' => [
            'judul' => $panduan['judul'],
            'awalan' => $panduan['butir'][0] ?? '',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
