<?php

namespace App\Filament\Resources\Medixa\Participants\RelationManagers;

use App\Enums\UserType;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\AdminInviter;
use Filament\Forms\Components\TextInput;
use InvalidArgumentException;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/** Who holds which level (1-4) on the participant. The last level-4 grant cannot be removed. */
class AccessGrantsRelationManager extends RelationManager
{
    protected static string $relationship = 'accessGrants';

    protected static ?string $title = 'People with access';

    protected static ?string $modelLabel = 'access grant';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('User')
                    ->options(fn (): array => User::query()
                        ->where('user_type', UserType::Portal->value)
                        ->orderBy('name')
                        ->get(['id', 'name', 'email'])
                        ->mapWithKeys(fn (User $user): array => [$user->id => $user->name.' ('.$user->email.')'])
                        ->all())
                    ->searchable()
                    ->required()
                    ->disabledOn('edit')
                    ->unique(
                        table: 'medixa_participant_user',
                        column: 'user_id',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('participant_id', $this->getOwnerRecord()->getKey()),
                    )
                    ->validationMessages(['unique' => 'This user already has access to this participant.']),
                Select::make('level')
                    ->options(fn (): array => static::levelOptions())
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'grantedBy']))
            ->defaultSort('level', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (ParticipantAccess $record): ?string => $record->user?->email),
                TextColumn::make('level')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state.' - '.config('medixa.levels.'.$state, 'Level '.$state))
                    ->color(fn (int $state): string => $state >= static::manageLevel() ? 'primary' : 'gray'),
                TextColumn::make('grantedBy.name')
                    ->label('Granted by')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label('Since')
                    ->dateTime('d/m/Y'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Grant access')
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'granted_by' => auth()->id()])
                    ->after(fn (ParticipantAccess $record) => $this->logChange($record, 'access_changed', 'Granted level '.$record->level.' by admin')),
                Action::make('inviteByEmail')
                    ->label('Invite by email')
                    ->icon('heroicon-o-envelope')
                    ->color('gray')
                    ->modalSubmitActionLabel('Send invitation')
                    ->modalDescription('For someone who may not have an account yet. They get an email link to create an account and see this participant at the level you choose.')
                    ->schema([
                        TextInput::make('email')->email()->required()->maxLength(255),
                        Select::make('level')->options(fn (): array => static::levelOptions())->default(1)->required(),
                    ])
                    ->action(function (array $data, Action $action): void {
                        /** @var Participant $participant */
                        $participant = $this->getOwnerRecord();
                        try {
                            $message = app(AdminInviter::class)->toParticipant($participant, $data['email'], (int) $data['level'], auth()->user());
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                            $action->halt();
                        }
                        Notification::make()->title($message)->success()->send();
                        $this->dispatch('medixa-invitations-changed');
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->before(function (ParticipantAccess $record, array $data, Action $action): void {
                        if ((int) ($data['level'] ?? $record->level) < static::manageLevel() && $this->isLastManager($record)) {
                            $this->blockLastManager($action);
                        }
                    })
                    ->after(fn (ParticipantAccess $record) => $this->logChange($record, 'access_changed', 'Level set to '.$record->level.' by admin')),
                DeleteAction::make()
                    ->label('Remove')
                    ->before(function (ParticipantAccess $record, Action $action): void {
                        if ($this->isLastManager($record)) {
                            $this->blockLastManager($action);
                        }
                    })
                    ->after(fn (ParticipantAccess $record) => $this->logChange($record, 'access_revoked', 'Access removed by admin')),
            ]);
    }

    /** @return array<int, string> */
    public static function levelOptions(): array
    {
        return collect(config('medixa.levels', []))
            ->mapWithKeys(fn (string $label, int $level): array => [$level => $level.' - '.$label])
            ->all();
    }

    protected static function manageLevel(): int
    {
        return (int) config('medixa.manage_level', 4);
    }

    protected function isLastManager(ParticipantAccess $record): bool
    {
        if ($record->level < static::manageLevel()) {
            return false;
        }

        return ! ParticipantAccess::query()
            ->where('participant_id', $record->participant_id)
            ->whereKeyNot($record->getKey())
            ->where('level', '>=', static::manageLevel())
            ->exists();
    }

    protected function blockLastManager(Action $action): void
    {
        Notification::make()
            ->title('This is the last level '.static::manageLevel().' manager.')
            ->body('Give another person level '.static::manageLevel().' first, then change or remove this one.')
            ->danger()
            ->send();

        $action->halt();
    }

    protected function logChange(ParticipantAccess $record, string $action, string $detail): void
    {
        /** @var Participant $participant */
        $participant = $this->getOwnerRecord();

        app(AccessLogger::class)->log($participant, $action, null, 'admin', $detail.' (user #'.$record->user_id.')');
    }
}
