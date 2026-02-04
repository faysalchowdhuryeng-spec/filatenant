<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use App\Filament\App\Resources\TenantProfileResource\Pages\TenantProfile;
use App\Filament\App\Resources\TenantRegistrationResource\Pages\TenantRegistration;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use App\Http\Middleware\ApplyTenantScopes;


class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('app')
            ->path('app')
            ->login()
            ->registration() // এটি অবশ্যই থাকতে হবে যাতে ইউজার রেজিস্টার করতে পারে
            ->tenant(Tenant::class, slugAttribute: 'slug') // স্লাগ ব্যবহার করা নিরাপদ
            ->tenantRegistration(TenantRegistration::class)
            ->tenantProfile(TenantProfile::class)
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                ApplyTenantScopes::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
            // ->plugins([
            // FilamentShieldPlugin::make(), // টেন্যান্ট এডমিনও শিল্ড ব্যবহার করতে পারবে
            // // FilamentGeneralSettingsPlugin::make()
            // //     ->setNavigationGroup('Settings')
            // //     ->setTitle('Company Settings')
            // //     ->setNavigationLabel('Settings')
            // //     // টেন্যান্ট এডমিনকে এক্সেস দেওয়া
            // //     ->canAccess(fn() => auth::user()->tenant_id !== null),
            // ]);


    }
}
