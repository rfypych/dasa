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
                    '<link rel="stylesheet" href="'.e(asset('css/filament-dasawisma.css')).'?v='.e((string) @filemtime(public_path('css/filament-dasawisma.css'))).'">'
                    .'<link rel="stylesheet" href="'.e(asset('css/filament-dasawisma-wisma.css')).'?v='.e((string) @filemtime(public_path('css/filament-dasawisma-wisma.css'))).'">'
                    .'<link rel="stylesheet" href="'.e(asset('css/filament-dasawisma-komponen.css')).'?v='.e((string) @filemtime(public_path('css/filament-dasawisma-komponen.css'))).'">'
                ),
            )
            // Maskot Wisma menyapa sekali di halaman masuk, sebelum formulir.
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => view('filament.masuk.wisma')->render(),
            )
            // Tombol Panduan per halaman. Isinya ditentukan App\Support\Panduan
            // dari nama rute dan peran pengguna.
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_ACTIONS_AFTER,
                fn () => view('filament.panduan.tombol'),
            )
            // Sambutan pertama per peran dan mesin panduan sorot. Diletakkan di
            // akhir body agar tidak mengganggu tata letak panel.
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): HtmlString => new HtmlString(
                    view('filament.panduan.onboarding')->render()
                    .'<script defer src="'.e(asset('js/wisma-panduan.js')).'?v='.e((string) @filemtime(public_path('js/wisma-panduan.js'))).'"></script>'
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
