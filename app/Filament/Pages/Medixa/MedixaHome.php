<?php

namespace App\Filament\Pages\Medixa;

use App\Filament\Pages\AdminHome;
use App\Filament\Resources\Medixa\AccessLogs\AccessLogResource;
use App\Filament\Resources\Medixa\CareUsers\CareUserResource;
use App\Filament\Resources\Medixa\Orders\OrderResource;
use App\Filament\Resources\Medixa\Organisations\OrganisationResource;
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
        return [
            ['label' => 'Participants', 'url' => ParticipantResource::getUrl('index'), 'icon' => 'heroicon-o-identification'],
            ['label' => 'Care users', 'url' => CareUserResource::getUrl('index'), 'icon' => 'heroicon-o-users'],
            ['label' => 'Organisations', 'url' => OrganisationResource::getUrl('index'), 'icon' => 'heroicon-o-building-office-2'],
            ['label' => 'Participant template', 'url' => ParticipantTemplate::getUrl(), 'icon' => 'heroicon-o-rectangle-stack'],
            ['label' => 'Card & wristband orders', 'url' => OrderResource::getUrl('index'), 'icon' => 'heroicon-o-shopping-bag'],
            ['label' => 'Access log', 'url' => AccessLogResource::getUrl('index'), 'icon' => 'heroicon-o-clipboard-document-list'],
        ];
    }
}
