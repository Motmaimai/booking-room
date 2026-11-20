<?php

namespace App\Providers\Filament;

use App\Filament\Pages\AdminDashboard;
use App\Filament\Resources\Places\Pages\ListPlaces;
use App\Filament\Resources\Places\Pages\ViewPlace;
use App\Http\Middleware\UpdateUserLastSeen;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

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
            // Trình chọn vị trí trên bản đồ — chỉ nạp ở các trang quản lý địa điểm
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => Blade::render("@vite('resources/js/maps/admin-location-picker.js')"),
                scopes: [ListPlaces::class, ViewPlace::class],
            )
            ->authMiddleware([
                Authenticate::class,
                UpdateUserLastSeen::class,
            ]);
    }
}
