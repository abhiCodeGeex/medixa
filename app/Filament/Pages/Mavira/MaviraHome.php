<?php

namespace App\Filament\Pages\Mavira;

use App\Filament\Pages\AdminHome;
use App\Filament\Resources\Mavira\AccessLogs\AccessLogResource;
use App\Filament\Resources\Mavira\Orders\OrderResource;
use App\Filament\Resources\Mavira\Owners\OwnerResource;
use App\Filament\Resources\Mavira\Patients\PatientResource;
use App\Filament\Widgets\Mavira\MaviraStatsOverview;

/**
 * Admin home when the ScanLink site is switched off: Mavira Health counts and Mavira Health shortcuts only.
 * Same slug and tile view as the ScanLink home, so /admin/dashboard keeps working.
 */
class MaviraHome extends AdminHome
{
    protected static ?string $title = 'Mavira Health admin';

    // Registered by AdminPanelProvider only when the ScanLink site is off (it shares AdminHome's slug).
    protected static bool $isDiscovered = false;

    protected function getHeaderWidgets(): array
    {
        return [MaviraStatsOverview::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function getDashboardTiles(): array
    {
        $tiles = [
            ['label' => 'Owners', 'url' => OwnerResource::getUrl('index'), 'icon' => 'heroicon-o-building-office-2'],
            ['label' => 'Patients', 'url' => PatientResource::getUrl('index'), 'icon' => 'heroicon-o-identification'],
            ['label' => 'Template settings', 'url' => PatientTemplate::getUrl(), 'icon' => 'heroicon-o-rectangle-stack'],
            ['label' => 'Access log', 'url' => AccessLogResource::getUrl('index'), 'icon' => 'heroicon-o-clipboard-document-list'],
        ];

        // Orders are hidden until switched on (config mavira.features.orders).
        if (OrderResource::ordersEnabled()) {
            $tiles[] = ['label' => 'Card & wristband orders', 'url' => OrderResource::getUrl('index'), 'icon' => 'heroicon-o-shopping-bag'];
        }

        return $tiles;
    }
}
