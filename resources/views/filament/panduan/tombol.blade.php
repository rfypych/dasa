@php
    use Filament\Support\Icons\Heroicon;

    $panduan = \App\Support\Panduan::untuk(request()->route()?->getName());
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
                <x-filament::button
                    color="gray"
                    size="sm"
                    outlined
                    :icon="Heroicon::OutlinedQuestionMarkCircle"
                >
                    Panduan
                </x-filament::button>
            </x-slot>

            <x-slot name="heading">
                {{ $panduan['judul'] }}
            </x-slot>

            <ol class="panduan-daftar">
                @foreach ($panduan['butir'] as $nomor => $butir)
                    <li>
                        <span class="panduan-nomor" aria-hidden="true">{{ $nomor + 1 }}</span>
                        <span>{{ $butir }}</span>
                    </li>
                @endforeach
            </ol>

            <p class="panduan-catatan">
                Panduan ini dapat dibuka lagi kapan saja lewat tombol <strong>Panduan</strong> di kanan atas halaman.
            </p>

            <x-slot name="footer">
                <x-filament::button
                    color="gray"
                    x-on:click="$dispatch('close-modal', { id: 'panduan-halaman' })"
                >
                    Mengerti
                </x-filament::button>
            </x-slot>
        </x-filament::modal>
    </div>
@endif
