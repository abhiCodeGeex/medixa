<?php

namespace App\Providers\Filament;

use App\Filament\Auth\ScanLinkAppAuthentication;
use App\Filament\Pages\AdminHome;
use App\Filament\Pages\ChangePassword;
use App\Filament\Pages\Mavira\MaviraHome;
use Filament\Auth\Pages\EditProfile;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsIconAlias;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $this->registerContent($this->basePanel($panel));
    }

    /**
     * With the ScanLink site switched off (Mavira Health's default) the admin panel holds only Mavira Health:
     * its resources, the patient template, a Mavira Health home and the admin's profile. ScanLink's
     * clients, resellers, code/label orders, pricing and email log are not registered at all, so
     * their URLs 404. With MAVIRA_SCANLINK_SITE=true the full ScanLink admin comes back.
     */
    private function registerContent(Panel $panel): Panel
    {
        if (config('mavira.scanlink_site')) {
            return $panel
                ->navigationGroups([
                    NavigationGroup::make('Client')->icon(Heroicon::OutlinedBuildingOffice2)->collapsible(),
                    NavigationGroup::make('Reseller')->icon(Heroicon::OutlinedTicket)->collapsible(),
                    NavigationGroup::make('Order')->icon(Heroicon::OutlinedShoppingCart)->collapsible(),
                    NavigationGroup::make('Settings')->icon(Heroicon::OutlinedCog6Tooth)->collapsible(),
                    NavigationGroup::make('Reports')->icon(Heroicon::OutlinedEnvelopeOpen)->collapsible(),
                ])
                ->navigationItems([$this->profileItem('Settings')])
                ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
                ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
                ->pages([AdminHome::class])
                ->homeUrl(fn (): string => AdminHome::getUrl());
        }

        return $panel
            ->navigationGroups([
                NavigationGroup::make('Mavira Health')->collapsible(false),
                NavigationGroup::make('Account')->collapsible(false),
            ])
            ->navigationItems([$this->profileItem('Account')])
            ->discoverResources(in: app_path('Filament/Resources/Mavira'), for: 'App\\Filament\\Resources\\Mavira')
            ->discoverPages(in: app_path('Filament/Pages/Mavira'), for: 'App\\Filament\\Pages\\Mavira')
            ->pages([MaviraHome::class, ChangePassword::class])
            ->homeUrl(fn (): string => MaviraHome::getUrl());
    }

    private function profileItem(string $group): NavigationItem
    {
        // Replaces Settings → Change Password with Profile (same page as user menu).
        return NavigationItem::make('Profile')
            ->url(fn (): string => EditProfile::getUrl(panel: 'admin'))
            ->icon(Heroicon::OutlinedUserCircle)
            ->group($group)
            ->sort(4)
            ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.auth.profile'));
    }

    private function basePanel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->spa()
            // Records the admin door, which canAccessPanel() reads — see LoginEntrance.
            ->login(\App\Filament\Auth\AdminLogin::class)
            // Self-registration disabled — legacy siteadmin had no open signup.
            ->passwordReset()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->profile(isSimple: false)
            ->multiFactorAuthentication([
                ScanLinkAppAuthentication::make()
                    ->recoverable()
                    ->brandName(config('mavira.brand.name')),
            ])
            ->colors([
                'primary' => Color::hex(config('mavira.brand.primary')),
            ])
            ->brandName(config('mavira.brand.name').' Admin')
            ->brandLogo(config('mavira.brand.logo'))
            ->darkModeBrandLogo(config('mavira.brand.logo')) // logo sits on a white tile in both themes
            ->brandLogoHeight('2.5rem')
            ->favicon(config('mavira.brand.icon'))
            ->sidebarCollapsibleOnDesktop()
            ->sidebarFullyCollapsibleOnDesktop()
            ->collapsedSidebarWidth('3.25rem')
            ->icons([
                PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => Heroicon::OutlinedBars3,
                PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => Heroicon::OutlinedBars3,
                PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL => Heroicon::OutlinedBars3,
                PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL => Heroicon::OutlinedBars3,
            ])
            ->globalSearch()
            ->globalSearchDebounce('400ms')
            ->collapsibleNavigationGroups()
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            // Testing only (MAVIRA_DEMO_LOGINS): one-tap admin account on the login page.
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): string => view('mavira.partials.demo-logins', ['accounts' => [['Admin', 'admin@yopmail.com']]])->render(),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => view('filament.hooks.sidebar-sign-out')->render(),
            )
            ->renderHook(
                PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE,
                fn (): string => view('filament.hooks.admin-back-button')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.navigation-feedback')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.sidebar-position')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.modal-open-fix')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.client-users-scroll')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.table-filters')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.form-validation-scroll')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.mobile-photo-capture')->render(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="'.asset('css/filament/scanlink-theme.css').'?v=81-mx2">',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.hooks.mobile-topbar-fix')->render(),
            )
            ->widgets([
                Widgets\AccountWidget::class,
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
            ]);
    }
}
