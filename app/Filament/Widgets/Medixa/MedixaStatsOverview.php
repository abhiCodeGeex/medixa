<?php

namespace App\Filament\Widgets\Medixa;

use App\Enums\UserType;
use App\Models\Medixa\AccessLog;
use App\Models\Medixa\Order;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\Participant;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Medixa counts, shown above the admin Participants list. */
class MedixaStatsOverview extends StatsOverviewWidget
{
    // Not discovered: shown on the Participants list and on the Medixa admin home (MedixaHome).
    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->admin_role?->canWrite() ?? false);
    }

    protected function getStats(): array
    {
        return [
            Stat::make('Participants', number_format(Participant::query()->count())),
            Stat::make('Active IDs', number_format(Participant::query()->where('id_active', true)->count())),
            Stat::make('Care users', number_format(User::query()->where('user_type', UserType::Portal->value)
                ->whereExists(fn ($q) => $q->from('medixa_participant_user')->whereColumn('medixa_participant_user.user_id', 'users.id'))
                ->count())),
            Stat::make('Scans (7 days)', number_format(AccessLog::query()
                ->where('action', 'scan')
                ->where('created_at', '>=', now()->subDays(7))
                ->count())),
            Stat::make('Organisations', number_format(Organisation::query()->count())),
            Stat::make('Open orders', number_format(Order::query()->whereIn('status', ['pending_payment', 'awaiting_invoice', 'paid', 'in_production'])->count()))
                ->description(number_format(Order::query()->count()).' in total'),
        ];
    }
}
