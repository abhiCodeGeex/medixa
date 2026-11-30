<?php

namespace App\Filament\Resources\Medixa\Orders;

use App\Models\Medixa\Order;
use App\Services\Medixa\AccessLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Status changes for an order, shared by the list and view pages. Each one is logged (order_status). */
class OrderActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [static::markPaid(), static::markInProduction(), static::markShipped(), static::cancel()];
    }

    public static function markPaid(): Action
    {
        return Action::make('markPaid')
            ->label('Mark paid')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Order $record): bool => in_array($record->status, ['pending_payment', 'awaiting_invoice'], true))
            ->action(fn (Order $record) => static::apply($record, ['status' => 'paid', 'paid_at' => $record->paid_at ?? now()]));
    }

    public static function markInProduction(): Action
    {
        return Action::make('markInProduction')
            ->label('Mark in production')
            ->icon(Heroicon::OutlinedWrenchScrewdriver)
            ->color('info')
            ->requiresConfirmation()
            ->visible(fn (Order $record): bool => $record->status === 'paid')
            ->action(fn (Order $record) => static::apply($record, ['status' => 'in_production']));
    }

    public static function markShipped(): Action
    {
        return Action::make('markShipped')
            ->label('Mark shipped')
            ->icon(Heroicon::OutlinedTruck)
            ->color('primary')
            ->visible(fn (Order $record): bool => in_array($record->status, ['paid', 'in_production'], true))
            ->schema([
                TextInput::make('tracking_number')->label('Tracking number')->required()->maxLength(255),
            ])
            ->action(fn (Order $record, array $data) => static::apply($record, [
                'status' => 'shipped',
                'shipped_at' => now(),
                'tracking_number' => trim((string) $data['tracking_number']),
            ]));
    }

    public static function cancel(): Action
    {
        return Action::make('cancelOrder')
            ->label('Cancel order')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The order is marked cancelled. Any refund is done in Stripe.')
            ->visible(fn (Order $record): bool => ! in_array($record->status, ['shipped', 'cancelled'], true))
            ->action(fn (Order $record) => static::apply($record, ['status' => 'cancelled']));
    }

    /** @param  array<string, mixed>  $changes */
    protected static function apply(Order $record, array $changes): void
    {
        $from = $record->statusLabel();
        $record->forceFill($changes)->save();

        $detail = 'Order '.$record->reference.': '.$from.' -> '.$record->statusLabel()
            .($record->tracking_number && isset($changes['tracking_number']) ? ' (tracking '.$record->tracking_number.')' : '');

        app(AccessLogger::class)->log(null, 'order_status', null, 'admin', $detail);

        Notification::make()->title('Order '.$record->reference.' is now '.$record->statusLabel())->success()->send();
    }
}
