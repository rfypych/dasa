@php
    use Filament\Support\Icons\Heroicon;

    $daftar = $perInduk->get($node->id, collect());
    $punyaAnak = $daftar->isNotEmpty();
    $ringkasan = $ringkas[$node->id] ?? ['kk' => 0, 'tingkat' => []];

    $jenjangAnak = match ($node->tingkat) {
        'DESA' => 'DUSUN',
        'DUSUN' => 'RW',
        'RW' => 'RT',
        'RT' => 'DASAWISMA',
        default => null,
    };
    $punyaPeringatan = ($jenjangAnak !== null && ($ringkasan['tingkat'][$jenjangAnak] ?? 0) === 0)
        || ($node->tingkat === 'DASAWISMA' && $ringkasan['kk'] === 0);
    $teksCari = strtolower(trim(($label[$node->tingkat] ?? $node->tingkat).' '.$node->nama.' '.($punyaPeringatan ? 'belum ada' : '')));
@endphp

@if ($punyaAnak)
    <details class="pohon-node" @if ($kedalaman === 0) open @endif data-pohon-tingkat="{{ $node->tingkat }}" data-pohon-teks="{{ $teksCari }}">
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
    <div class="pohon-baris pohon-daun" style="--kedalaman: {{ $kedalaman }}" data-pohon-tingkat="{{ $node->tingkat }}" data-pohon-teks="{{ $teksCari }}">
        <span class="pohon-panah" aria-hidden="true"></span>

        @include('filament.wilayah.isi', [
            'ringkasan' => $ringkasan,
            'punyaAnak' => $punyaAnak,
        ])
    </div>
@endif
