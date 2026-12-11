<?php

namespace App\Filament\Pages\Medixa;

use App\Filament\Pages\AdminHome;
use App\Filament\Resources\Medixa\AccessLogs\AccessLogResource;
use App\Filament\Resources\Medixa\Orders\OrderResource;
use App\Filament\Resources\Medixa\Owners\OwnerResource;
use App\Filament\Resources\Medixa\Participants\ParticipantResource;
use App\Filament\Widgets\Medixa\MedixaStatsOverview;

/**
 * Admin home when the ScanLink site is switched off: Medixa counts and Medixa shortcuts only.
 * Same slug and tile view as the ScanLink home, so /admin/dashboard keeps working.
 */
class MedixaHome extends AdminHome
{
    protected static ?string $title = 'Medixa admin';

    // Registered by AdminPanelProvider only when the ScanLink site is off (it shares AdminHome's slug).
    protected static bool $isDiscovered = false;

    protected function getHeaderWidgets(): array
    {
        return [MedixaStatsOverview::class];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    public function getDashboardTiles(): array
    {
        $tiles = [
            ['label' => 'Owners', 'url' => OwnerResource::getUrl('index'), 'icon' => 'heroicon-o-building-office-2'],
            ['label' => 'Patients', 'url' => ParticipantResource::getUrl('index'), 'icon' => 'heroicon-o-identification'],
            ['label' => 'Template settings', 'url' => ParticipantTemplate::getUrl(), 'icon' => 'heroicon-o-rectangle-stack'],
            ['label' => 'Access log', 'url' => AccessLogResource::getUrl('index'), 'icon' => 'heroicon-o-clipboard-document-list'],
        ];

        // Orders are hidden until switched on (config medixa.features.orders).
        if (OrderResource::ordersEnabled()) {
            $tiles[] = ['label' => 'Card & wristband orders', 'url' => OrderResource::getUrl('index'), 'icon' => 'heroicon-o-shopping-bag'];
        }

        return $tiles;
    }
}
