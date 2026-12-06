@php
    use App\Filament\Resources\Wilayahs\WilayahResource;

    $jenjangAnak = match ($node->tingkat) {
        'DESA' => 'DUSUN',
        'DUSUN' => 'RW',
        'RW' => 'RT',
        'RT' => 'DASAWISMA',
        default => null,
    };

    $jumlahAnak = $jenjangAnak
        ? ($ringkasan['tingkat'][$jenjangAnak] ?? 0)
        : null;

    $kosong = $jenjangAnak !== null && $jumlahAnak === 0;
    $tanpaKk = $node->tingkat === 'DASAWISMA' && $ringkasan['kk'] === 0;
@endphp

<span class="pohon-jenjang pohon-jenjang--{{ strtolower($node->tingkat) }}">
    {{ $label[$node->tingkat] ?? $node->tingkat }}
</span>

<span class="pohon-nama">{{ $node->nama }}</span>

<span class="pohon-ringkas">
    @foreach ($urutanRingkas as $tingkat)
        @if (($ringkasan['tingkat'][$tingkat] ?? 0) > 0)
            <span>{{ $ringkasan['tingkat'][$tingkat] }} {{ $label[$tingkat] }}</span>
        @endif
    @endforeach

    @if ($ringkasan['kk'] > 0)
        <span>{{ $ringkasan['kk'] }} KK</span>
    @endif

    @if ($kosong)
        <span
            class="pohon-kosong-lencana"
            title="Belum ada {{ $label[$jenjangAnak] ?? $jenjangAnak }} di bawah {{ $node->nama }}"
        >
            Belum ada {{ $label[$jenjangAnak] ?? $jenjangAnak }}
        </span>
    @elseif ($tanpaKk)
        <span class="pohon-kosong-lencana" title="Belum ada keluarga terdata di {{ $node->nama }}">
            Belum ada KK
        </span>
    @endif
</span>

@if ($bolehSusun)
    <span class="pohon-aksi-ctn" onclick="event.stopPropagation()">
        @if ($node->tingkat !== 'DASAWISMA')
            <a
                class="pohon-aksi"
                href="{{ WilayahResource::getUrl('create', ['induk_id' => $node->id]) }}"
                aria-label="Tambah bawahan di bawah {{ $node->nama }}"
            >
                + Tambah bawahan
            </a>
        @endif

        <a
            class="pohon-aksi pohon-aksi--ubah"
            href="{{ WilayahResource::getUrl('edit', ['record' => $node]) }}"
            aria-label="Ubah {{ $node->nama }}"
        >
            Ubah
        </a>
    </span>
@endif
