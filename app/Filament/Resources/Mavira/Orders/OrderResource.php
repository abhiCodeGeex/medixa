<?php

namespace App\Filament\Resources\Mavira\Orders;

use App\Filament\Resources\Mavira\Concerns\AuthorizesMaviraAdmin;
use App\Filament\Resources\Mavira\Orders\Pages\ListOrders;
use App\Filament\Resources\Mavira\Orders\Pages\ViewOrder;
use App\Models\Mavira\Order;
use App\Models\Mavira\OrderItem;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** ID product orders. Admin can only move the status along (no create / edit / delete). */
class OrderResource extends Resource
{
    use AuthorizesMaviraAdmin;

    protected static ?string $model = Order::class;

    protected static ?string $slug = 'mavira/orders';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Mavira Health';

    protected static ?string $navigationLabel = 'Orders';

    protected static ?string $modelLabel = 'order';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'reference';

    public const PAYMENT_METHODS = ['stripe' => 'Card (Stripe)', 'invoice' => 'Invoice'];

    /** Orders are hidden until the client turns them on (config mavira.features.orders). */
    public static function ordersEnabled(): bool
    {
        return (bool) config('mavira.features.orders', false);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::ordersEnabled() && parent::shouldRegisterNavigation();
    }

    public static function canAccess(): bool
    {
        return static::ordersEnabled() && parent::canAccess();
    }

    public static function canViewAny(): bool
    {
        return static::ordersEnabled() && static::maviraAdmin();
    }

    public static function canView($record): bool
    {
        return static::ordersEnabled() && static::maviraAdmin();
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function statusColor(?string $status): string
    {
        return match ($status) {
            'paid' => 'success',
            'in_production' => 'info',
            'shipped' => 'primary',
            'cancelled' => 'danger',
            default => 'warning',
        };
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Order')->columns(3)->schema([
                TextEntry::make('reference')->copyable(),
                TextEntry::make('status')->badge()
                    ->formatStateUsing(fn (?string $state): string => Order::STATUSES[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => static::statusColor($state)),
                TextEntry::make('payment_method')->label('Payment')
                    ->formatStateUsing(fn (?string $state): string => static::PAYMENT_METHODS[$state] ?? (string) $state),
                TextEntry::make('user.name')->label('Customer')->helperText(fn (Order $record): ?string => $record->user?->email),
                TextEntry::make('user.business_name')->label('Business')->placeholder('-'),
                TextEntry::make('created_at')->label('Placed')->dateTime('d/m/Y H:i'),
                TextEntry::make('subtotal_cents')->label('Subtotal')->formatStateUsing(fn ($state): string => Order::money((int) $state)),
                TextEntry::make('shipping_cents')->label('Shipping')->formatStateUsing(fn ($state): string => Order::money((int) $state)),
                TextEntry::make('gst_cents')->label('GST included')->formatStateUsing(fn ($state): string => Order::money((int) $state)),
                TextEntry::make('total_cents')->label('Total')->weight('bold')
                    ->formatStateUsing(fn ($state, Order $record): string => Order::money((int) $state).' '.$record->currency),
                TextEntry::make('paid_at')->label('Paid')->dateTime('d/m/Y H:i')->placeholder('-'),
                TextEntry::make('notes')->placeholder('-')->columnSpanFull(),
            ]),
            Section::make('Items')->schema([
                RepeatableEntry::make('items')
                    ->hiddenLabel()
                    ->table([
                        RepeatableEntry\TableColumn::make('Product'),
                        RepeatableEntry\TableColumn::make('Patient'),
                        RepeatableEntry\TableColumn::make('Qty'),
                        RepeatableEntry\TableColumn::make('Unit'),
                        RepeatableEntry\TableColumn::make('Line'),
                    ])
                    ->schema([
                        TextEntry::make('product')->formatStateUsing(fn ($state, OrderItem $record): string => $record->productName()),
                        TextEntry::make('patient.full_name')->placeholder('-'),
                        TextEntry::make('quantity'),
                        TextEntry::make('unit_cents')->formatStateUsing(fn ($state): string => Order::money((int) $state)),
                        TextEntry::make('line_cents')->formatStateUsing(fn ($state): string => Order::money((int) $state)),
                    ]),
            ]),
            Section::make('Shipping')->columns(3)->schema([
                TextEntry::make('ship_name')->label('Name')->placeholder('-'),
                TextEntry::make('ship_phone')->label('Phone')->placeholder('-'),
                TextEntry::make('ship_address')->label('Address')->placeholder('-'),
                TextEntry::make('shipped_at')->label('Shipped')->dateTime('d/m/Y H:i')->placeholder('-'),
                TextEntry::make('tracking_number')->label('Tracking number')->placeholder('-')->copyable(),
            ]),
            Section::make('Stripe')->columns(2)->collapsed()->schema([
                TextEntry::make('stripe_session_id')->label('Checkout session')->placeholder('-')->copyable(),
                TextEntry::make('stripe_payment_intent')->label('Payment intent')->placeholder('-')->copyable(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('reference')->searchable()->copyable(),
                TextColumn::make('user.name')
                    ->label('Customer')
                    ->description(fn (Order $record): ?string => $record->user?->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('user.business_name')->label('Business')->placeholder('-'),
                TextColumn::make('status')->badge()
                    ->formatStateUsing(fn (?string $state): string => Order::STATUSES[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => static::statusColor($state)),
                TextColumn::make('payment_method')->label('Payment')
                    ->formatStateUsing(fn (?string $state): string => static::PAYMENT_METHODS[$state] ?? (string) $state),
                TextColumn::make('total_cents')->label('Total')->sortable()
                    ->formatStateUsing(fn ($state): string => Order::money((int) $state)),
                TextColumn::make('created_at')->label('Created')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Order::STATUSES),
                SelectFilter::make('payment_method')->label('Payment method')->options(static::PAYMENT_METHODS),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make(OrderActions::all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
