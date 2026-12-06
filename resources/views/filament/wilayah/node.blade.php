@php
    use Filament\Support\Icons\Heroicon;

    $daftar = $perInduk->get($node->id, collect());
    $punyaAnak = $daftar->isNotEmpty();
    $ringkasan = $ringkas[$node->id] ?? ['kk' => 0, 'tingkat' => []];
@endphp

@if ($punyaAnak)
    <details class="pohon-node" @if ($kedalaman === 0) open @endif>
        <summary class="pohon-baris" style="--kedalaman: {{ $kedalaman }}">
            <span class="pohon-panah" aria-hidden="true">
                <x-filament::icon :icon="Heroicon::OutlinedChevronRight" />
            </span>

            @include('filament.wilayah.isi', [
                'ringkasan' => $ringkasan,
                'punyaAnak' => $punyaAnak,
            ])
        </summary>

        <div class="pohon-anak">
            @foreach ($daftar as $anak)
                @include('filament.wilayah.node', [
                    'node' => $anak,
                    'kedalaman' => $kedalaman + 1,
                ])
            @endforeach
        </div>
    </details>
@else
    <div class="pohon-baris pohon-daun" style="--kedalaman: {{ $kedalaman }}">
        <span class="pohon-panah" aria-hidden="true"></span>

        @include('filament.wilayah.isi', [
            'ringkasan' => $ringkasan,
            'punyaAnak' => $punyaAnak,
        ])
    </div>
@endif
