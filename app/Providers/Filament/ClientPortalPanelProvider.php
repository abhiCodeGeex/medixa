<?php

namespace App\Providers\Filament;

use App\Filament\Portal\Auth\Login;
use App\Filament\Portal\Auth\Register;
use App\Filament\Portal\Pages\FormSubmissions;
use App\Filament\Portal\Pages\FormSubmissionView;
use App\Filament\Portal\Pages\PortalDashboard;
use App\Filament\Portal\Pages\VocDashboard;
use App\Filament\Portal\Resources\Profiles\ProfileResource;
use App\Http\Middleware\ConfineVocCardHolder;
use App\Http\Middleware\EnsurePortalPasswordChanged;
use App\Http\Middleware\RedirectDeniedPortalActions;
use App\Models\HowToTutorial;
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
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class ClientPortalPanelProvider extends PanelProvider
{
    /** Signed-out pages that show the public site's header and footer. */
    private const SITE_CHROME_PAGES = [
        Register::class,
        \Filament\Auth\Pages\PasswordReset\RequestPasswordReset::class,
        \Filament\Auth\Pages\PasswordReset\ResetPassword::class,
    ];

    /**
     * How to submenu — DB catalog with legacy defaults fallback.
     *
     * @return list<array{label: string, url: string}>
     */
    protected function howToTutorials(): array
    {
        return array_map(
            fn (array $item): array => [
                'label' => $item['title'],
                'url' => $item['url'],
            ],
            HowToTutorial::catalog(),
        );
    }

    /**
     * The client menu (Dashboard, My Account, How to). A VOCC session gets legacy's card holder
     * menu instead: VOCC Dashboard and Sign out.
     */
    protected static function isClientMenu(): bool
    {
        return ! ConfineVocCardHolder::fences(auth()->user());
    }

    public function panel(Panel $panel): Panel
    {
        $howToItems = [];

        foreach ($this->howToTutorials() as $index => $tutorial) {
            $howToItems[] = NavigationItem::make($tutorial['label'])
                ->url($tutorial['url'], shouldOpenInNewTab: true)
                ->icon(Heroicon::OutlinedPlayCircle)
                ->group('How to')
                ->visible(fn (): bool => self::isClientMenu())
                ->sort(100 + $index);
        }

        return $panel
            ->id('portal')
            ->path('portal')
            ->spa()
            // No global search in the portal topbar. ProfileResource declares a
            // $recordTitleAttribute, which is what made Filament put the field there.
            ->globalSearch(false)
            ->login(Login::class)
            ->registration(Register::class)
            ->passwordReset()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->profile(isSimple: false)
            // Land on Master Code List (profiles) as the first page after login.
            // A VOCC session's home is the card holder dashboard; everything else is the client's.
            ->homeUrl(fn (): string => self::isClientMenu()
                ? ProfileResource::getUrl('index')
                : VocDashboard::getUrl(panel: 'portal'))
            ->colors([
                'primary' => Color::hex(config('medixa.brand.primary')),
            ])
            ->brandName(config('medixa.brand.name'))
            ->brandLogo(config('medixa.brand.logo'))
            ->darkModeBrandLogo(config('medixa.brand.logo')) // logo sits on a white tile in both themes
            ->brandLogoHeight('2.5rem')
            ->favicon(config('medixa.brand.icon'))
            ->sidebarCollapsibleOnDesktop()
            ->sidebarFullyCollapsibleOnDesktop()
            ->collapsedSidebarWidth('3.25rem')
            ->icons([
                PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => Heroicon::OutlinedBars3,
                PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => Heroicon::OutlinedBars3,
                PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL => Heroicon::OutlinedBars3,
                PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL => Heroicon::OutlinedBars3,
            ])
            ->collapsibleNavigationGroups()
            // Live logged-in top nav: Contact us | Dashboard | My Account | How to
            ->navigationGroups([
                NavigationGroup::make('My Account')
                    ->icon(Heroicon::OutlinedUserCircle)
                    ->collapsible(),
                NavigationGroup::make('How to')
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->collapsible(),
            ])
            ->navigationItems([
                NavigationItem::make('Dashboard')
                    ->url(fn (): string => ProfileResource::getUrl('index'))
                    ->icon(Heroicon::OutlinedHome)
                    ->isActiveWhen(fn (): bool => request()->is('portal/profiles*'))
                    ->visible(fn (): bool => self::isClientMenu())
                    ->sort(-30),
                ...$howToItems,
            ])
            ->discoverResources(in: app_path('Filament/Portal/Resources'), for: 'App\\Filament\\Portal\\Resources')
            ->discoverPages(in: app_path('Filament/Portal/Pages'), for: 'App\\Filament\\Portal\\Pages')
            ->pages([
                PortalDashboard::class,
                FormSubmissions::class,
                FormSubmissionView::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Portal/Widgets'), for: 'App\\Filament\\Portal\\Widgets')
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): string => view('filament.hooks.sidebar-sign-out')->render(),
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
                fn (): string => view('filament.hooks.table-filters')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.form-validation-scroll')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.themed-dialog')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.mobile-photo-capture')->render(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="'.asset('css/filament/scanlink-theme.css').'?v=85-mx2">'
                    .'<link rel="stylesheet" href="'.asset('css/filament/portal-dark.css').'?v=15-mx2">',
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.hooks.flatpickr-datepicker')->render(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.hooks.mobile-topbar-fix')->render(),
            )
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.hooks.force-light-auth')->render(),
            )
            // Registration and forgotten-password pages inside the site header and footer, as
            // legacy had them (controller/register.php, welcome.php action_forgot).
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">'
                    .'<link rel="stylesheet" href="'.asset('css/marketing.css').'?v=11">',
                scopes: self::SITE_CHROME_PAGES,
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): string => view('filament.hooks.register-site-header', ['howToLinks' => HowToTutorial::catalog()])->render(),
                scopes: self::SITE_CHROME_PAGES,
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.hooks.register-site-footer')->render(),
                scopes: self::SITE_CHROME_PAGES,
            )
            ->widgets([])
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
                // Before Livewire renders the login page at all (it only ever redirects).
                \App\Http\Middleware\RedirectPortalLoginPage::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RedirectDeniedPortalActions::class,
                EnsurePortalPasswordChanged::class,
                \App\Http\Middleware\ConfineVocCardHolder::class,
            ]);
    }
}
