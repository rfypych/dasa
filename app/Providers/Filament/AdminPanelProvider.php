<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\AvatarProviders\AvatarDasawisma;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('DASA')
            // Halaman masuk memakai merek dari paket aset: mark DASA beranimasi
            // (keadaan "wave") berdampingan dengan wordmark. Halaman panel tetap
            // memakai logo teks dengan ikon statis dari CSS.
            ->brandLogo(fn (): ?HtmlString => request()->routeIs('filament.admin.auth.login')
                ? new HtmlString(view('filament.masuk.merek')->render())
                : null)
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/dasa-ikon.svg'))
            ->defaultAvatarProvider(AvatarDasawisma::class)
            ->colors([
                // Palet biru bawaan Filament. Shade 600 adalah
                // oklch(54.6% .245 262.881) atau #155DFC, dipakai tombol,
                // tautan, grafik, dan warna maskot Wisma.
                'primary' => Color::Blue,
                'success' => Color::Green,
                'danger' => Color::Rose,
                'warning' => Color::Amber,
                'info' => Color::Sky,
            ])
            ->maxContentWidth(Width::Full)
            ->darkMode(false)
            ->sidebarWidth('16.25rem')
            ->sidebarCollapsibleOnDesktop()
            ->spa()
            ->unsavedChangesAlerts()
            ->databaseTransactions()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->navigationGroups([
                'Pendataan',
                'Laporan',
                'Pengaturan',
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString(
                    '<link rel="icon" href="/favicon.ico" sizes="48x48 32x32 16x16">'
                    .'<link rel="manifest" href="/site.webmanifest">'
                    .'<link rel="apple-touch-icon" sizes="180x180" href="/images/dasa-ikon-180.png">'
                    .'<meta name="theme-color" content="#155DFC">'
                    .'<meta name="mobile-web-app-capable" content="yes">'
                    .'<meta name="apple-mobile-web-app-capable" content="yes">'
                    .'<meta name="apple-mobile-web-app-status-bar-style" content="default">'
                    .'<meta name="apple-mobile-web-app-title" content="DASA">'
                    .'<link rel="stylesheet" href="'.e(asset('css/filament-dasawisma.css')).'?v='.e((string) @filemtime(public_path('css/filament-dasawisma.css'))).'">'
                    .'<link rel="stylesheet" href="'.e(asset('css/filament-dasawisma-wisma.css')).'?v='.e((string) @filemtime(public_path('css/filament-dasawisma-wisma.css'))).'">'
                    .'<link rel="stylesheet" href="'.e(asset('css/filament-dasawisma-komponen.css')).'?v='.e((string) @filemtime(public_path('css/filament-dasawisma-komponen.css'))).'">'
                ),
            )
            // Kaki halaman masuk: hanya kontak bantuan admin desa.
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => view('filament.tentang.masuk-kaki')->render(),
            )
            // Kartu ringkas Tentang DASA di bagian bawah bilah samping untuk semua peran.
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => view('filament.tentang.sidebar-footer')->render(),
            )
            // Tombol tutup drawer sidebar khusus layar sempit (desktop pakai tombol collapse topbar).
            ->renderHook(
                PanelsRenderHook::SIDEBAR_LOGO_AFTER,
                fn (): HtmlString => new HtmlString(
                    '<button type="button" class="dasa-sidebar-tutup" aria-label="Tutup menu" x-data="{}" x-on:click="$store.sidebar.close()">&times;</button>'
                ),
            )
            // Tombol Panduan per halaman. Isinya ditentukan App\Support\Panduan
            // dari nama rute dan peran pengguna.
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_ACTIONS_AFTER,
                fn () => view('filament.panduan.tombol'),
            )
            // Pendamping Wisma: satu baris konteks di atas isi halaman yang
            // mengikuti halaman dan langkah formulir yang sedang dibuka.
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_WIDGETS_BEFORE,
                fn (): string => view('filament.panduan.pendamping')->render(),
            )
            // Sambutan pertama per peran dan mesin panduan sorot. Diletakkan di
            // akhir body agar tidak mengganggu tata letak panel.
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): HtmlString => new HtmlString(
                    view('filament.panduan.onboarding')->render()
                    .'<script defer src="'.e(asset('js/wisma-panduan.js')).'?v='.e((string) @filemtime(public_path('js/wisma-panduan.js'))).'"></script>'
                    .'<script>if("serviceWorker"in navigator&&window.isSecureContext){window.addEventListener("load",function(){navigator.serviceWorker.register("/sw.js",{scope:"/"}).catch(function(){});});}</script>'
                ),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
