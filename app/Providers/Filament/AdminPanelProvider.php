<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Navigation\NavigationGroup;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use App\Filament\Pages\AdminDashboard;
use App\Http\Middleware\UpdateUserLastSeen;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin-checkinnao')
            ->maxContentWidth('full')
            ->login()
            ->profile()
            ->colors([
                'primary' => Color::Rose,
            ])
            ->brandName('CheckinNao Admin')
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('17rem')
            // Thứ tự & nhóm menu: các chức năng cùng nghiệp vụ được gộp vào một nhóm có thể thu gọn
            ->navigationGroups([
                NavigationGroup::make('Đặt phòng'),
                NavigationGroup::make('Khách sạn'),
                NavigationGroup::make('Cộng đồng check-in'),
                NavigationGroup::make('Blog')->collapsed(),
                NavigationGroup::make('Chăm sóc khách hàng'),
                NavigationGroup::make('Hệ thống')->collapsed(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                AdminDashboard::class,
            ])
            ->homeUrl(fn () => AdminDashboard::getUrl())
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
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                UpdateUserLastSeen::class,
            ]);
    }
}
