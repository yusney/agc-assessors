<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use AGC\Filament\Pages\ContactSettingsPage;
use AGC\Filament\Pages\FooterSettingsPage;
use AGC\Filament\Pages\SeoSettingsPage;
use AGC\Filament\Pages\SocialMediaSettingsPage;
use AGC\Filament\Pages\TrustBarSettingsPage;
use AGC\Filament\Pages\WorkWithUsSettingsPage;
use AGC\Filament\Resources\ContactMessageResource;
use AGC\Filament\Resources\HomeSectionResource;
use AGC\Filament\Resources\JobApplicationResource;
use AGC\Filament\Resources\McpChangeResource;
use AGC\Filament\Resources\McpTokenResource;
use AGC\Filament\Resources\MenuItemResource;
use AGC\Filament\Resources\NewsletterSubscriberResource;
use AGC\Filament\Resources\NewsResource;
use AGC\Filament\Resources\OfficeResource;
use AGC\Filament\Resources\PageResource;
use AGC\Filament\Resources\ServiceResource;
use AGC\Filament\Resources\TeamMemberResource;
use AGC\Filament\Resources\UserResource;
use App\Http\Controllers\Admin\MicrosoftLoginController;
use App\Support\MicrosoftLogin;
use Awcodes\Curator\CuratorPlugin;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile(isSimple: false)
            ->routes(function (): void {
                Route::middleware('throttle:20,1')->group(function (): void {
                    Route::get('/auth/microsoft', [MicrosoftLoginController::class, 'redirect'])->name('auth.microsoft');
                    Route::get('/auth/microsoft/callback', [MicrosoftLoginController::class, 'callback'])->name('auth.microsoft.callback');
                });
            })
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): ?View => MicrosoftLogin::isEnabled() ? view('filament.auth.microsoft-login', ['url' => MicrosoftLogin::url()]) : null,
            )
            ->multiFactorAuthentication([
                AppAuthentication::make()->recoverable()->brandName('AGC Assessors'),
            ])
            ->bootUsing(function (): void {
                App::setLocale('es');
            })
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->colors([
                'primary' => Color::hex('#00346f'),
            ])
            ->navigationGroups([
                'Contenido',
                'Solicitudes',
                'Configuración',
                'Sistema',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->resources([
                HomeSectionResource::class,
                PageResource::class,
                NewsResource::class,
                ServiceResource::class,
                TeamMemberResource::class,
                ContactMessageResource::class,
                JobApplicationResource::class,
                NewsletterSubscriberResource::class,
                MenuItemResource::class,
                OfficeResource::class,
                UserResource::class,
                McpTokenResource::class,
                McpChangeResource::class,
            ])
            ->plugins([
                CuratorPlugin::make()
                    ->label('Archivo')
                    ->pluralLabel('Biblioteca de medios')
                    ->navigationIcon('heroicon-o-photo')
                    ->navigationGroup('Contenido')
                    ->navigationSort(10)
                    ->registerNavigation(true),
                FilamentShieldPlugin::make()
                    ->navigationGroup('Sistema')
                    ->navigationSort(2),
            ])
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
                ContactSettingsPage::class,
                FooterSettingsPage::class,
                SeoSettingsPage::class,
                SocialMediaSettingsPage::class,
                TrustBarSettingsPage::class,
                WorkWithUsSettingsPage::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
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
