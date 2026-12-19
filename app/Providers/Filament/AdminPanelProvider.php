<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Panel;
use App\Filament\Dashboard;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\Support\Colors\Color;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Routing\Middleware\SubstituteBindings;
use App\Http\Middleware\EnsureOperatorHasSecondFactor;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('Portos')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->strictAuthorization()
            ->profile()
            ->multiFactorAuthentication(
                [AppAuthentication::make()->recoverable()],
                isRequired: true,
            )
            ->multiFactorAuthenticationRequiredMiddlewareName(EnsureOperatorHasSecondFactor::class)
            ->colors([
                'primary' => [
                    50 => 'oklch(0.975 0.012 205)',
                    100 => 'oklch(0.945 0.028 205)',
                    200 => 'oklch(0.89 0.05 205)',
                    300 => 'oklch(0.81 0.072 205)',
                    400 => 'oklch(0.7 0.09 205)',
                    500 => 'oklch(0.57 0.09 205)',
                    600 => 'oklch(0.48 0.08 205)',
                    700 => 'oklch(0.41 0.067 205)',
                    800 => 'oklch(0.35 0.053 205)',
                    900 => 'oklch(0.3 0.042 205)',
                    950 => 'oklch(0.22 0.032 205)',
                ],
                'gray' => Color::Slate,
                'info' => Color::hex('#3b5bdb'),
                'warning' => Color::Amber,
            ])
            ->font('Instrument Sans')
            ->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(Width::Full)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
