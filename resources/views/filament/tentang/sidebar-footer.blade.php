@php
    $aktif = request()->routeIs('filament.admin.pages.tentang');
    $url = \App\Filament\Pages\TentangAplikasi::getUrl();
@endphp

<div class="dasa-sidebar-kaki-ctn">
    <a
        href="{{ $url }}"
        wire:navigate
        x-on:click="if (window.innerWidth < 1024) { $store.sidebar.close(); }"
        @class(['dasa-sidebar-kaki', 'is-active' => $aktif])
        @if ($aktif) aria-current="page" @endif
        title="Tentang DASA, SMK PGRI 1 Ngawi"
    >
        <span class="dasa-sidebar-kaki-ikon" aria-hidden="true">
            <img src="{{ asset('images/dasa-ikon.svg') }}" alt="" width="28" height="28" />
        </span>

        <span class="dasa-sidebar-kaki-teks">
            <strong>Tentang DASA</strong>
            <span>SMK PGRI 1 Ngawi</span>
        </span>

        <svg class="dasa-sidebar-kaki-panah" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M7.5 5 12.5 10 7.5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
    </a>
</div>
