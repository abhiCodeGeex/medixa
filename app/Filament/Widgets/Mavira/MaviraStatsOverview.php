<?php

namespace App\Filament\Widgets\Mavira;

use App\Filament\Resources\Mavira\Orders\OrderResource;
use App\Models\Mavira\AccessLog;
use App\Models\Mavira\Order;
use App\Models\Mavira\Patient;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Mavira Health counts, shown on the Mavira Health admin home only. */
class MaviraStatsOverview extends StatsOverviewWidget
{
    // Not discovered: shown only on the Mavira Health admin home (MaviraHome).
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->admin_role?->canWrite() ?? false);
    }

    protected function getStats(): array
    {
        $stats = [
            Stat::make('Owners', number_format(User::query()->where('care_account', User::CARE_OWNER)->count())),
            Stat::make('Users', number_format(User::query()->where('care_account', User::CARE_USER)->count())),
            Stat::make('Patients', number_format(Patient::query()->count())),
            Stat::make('Active IDs', number_format(Patient::query()->where('id_active', true)->count())),
            Stat::make('Scans (7 days)', number_format(AccessLog::query()
                ->where('action', 'scan')
                ->where('created_at', '>=', now()->subDays(7))
                ->count())),
        ];

        // Orders are hidden until switched on (config mavira.features.orders).
        if (OrderResource::ordersEnabled()) {
            $stats[] = Stat::make('Open orders', number_format(Order::query()->whereIn('status', ['pending_payment', 'awaiting_invoice', 'paid', 'in_production'])->count()))
                ->description(number_format(Order::query()->count()).' in total');
        }

        return $stats;
    }
}
