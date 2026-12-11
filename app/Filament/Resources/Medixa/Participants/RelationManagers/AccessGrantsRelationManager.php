<?php

namespace App\Filament\Resources\Medixa\Participants\RelationManagers;

use App\Enums\UserType;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\AdminInviter;
use App\Services\Medixa\Roles;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;
use InvalidArgumentException;

/**
 * Who holds which role (Family / Carer / Doctor / Manager, + Edit Profile) on the participant.
 * The owner stays Manager and the last Manager cannot be changed or removed.
 */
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
                Select::make('role')
                    ->options(fn (): array => Roles::options())
                    ->default(Roles::FAMILY)
                    ->required(),
                Toggle::make('can_edit')
                    ->label('Edit Profile')
                    ->helperText('May add, change and remove information in the sections they can see. Managers always can.'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user', 'grantedBy']))
            ->defaultSort('created_at')
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (ParticipantAccess $record): ?string => $record->user?->email),
                TextColumn::make('role')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Roles::label($state))
                    ->color(fn (?string $state): string => $state === Roles::MANAGER ? 'primary' : 'gray'),
                IconColumn::make('can_edit')
                    ->label('Edit Profile')
                    ->boolean()
                    ->getStateUsing(fn (ParticipantAccess $record): bool => $record->role === Roles::MANAGER || (bool) $record->can_edit),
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
                    ->mutateDataUsing(fn (array $data): array => self::normaliseData($data) + ['granted_by' => auth()->id()])
                    ->after(fn (ParticipantAccess $record) => $this->logChange($record, 'access_changed', 'Granted '.$record->describe().' by admin')),
                Action::make('inviteByEmail')
                    ->label('Invite by email')
                    ->icon('heroicon-o-envelope')
                    ->color('gray')
                    ->modalSubmitActionLabel('Send invitation')
                    ->modalDescription('For someone who may not have an account yet. They get an email link to create an account and see this participant with the role you choose.')
                    ->schema([
                        TextInput::make('email')->email()->required()->maxLength(255),
                        Select::make('role')->options(fn (): array => Roles::options())->default(Roles::FAMILY)->required(),
                        Toggle::make('can_edit')->label('Edit Profile'),
                    ])
                    ->action(function (array $data, Action $action): void {
                        /** @var Participant $participant */
                        $participant = $this->getOwnerRecord();
                        try {
                            $message = app(AdminInviter::class)->toParticipant($participant, $data['email'], (string) $data['role'], (bool) ($data['can_edit'] ?? false), auth()->user());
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
                    ->mutateDataUsing(fn (array $data): array => self::normaliseData($data))
                    ->before(function (ParticipantAccess $record, array $data, Action $action): void {
                        $role = (string) ($data['role'] ?? $record->role);
                        if ($role !== Roles::MANAGER && $this->isOwner($record)) {
                            $this->block($action, "The participant's owner is always a Manager.", 'Change the owner on the participant first.');
                        }
                        if ($role !== Roles::MANAGER && $this->isLastManager($record)) {
                            $this->block($action, 'This is the last Manager.', 'Make another person a Manager first, then change or remove this one.');
                        }
                    })
                    ->after(fn (ParticipantAccess $record) => $this->logChange($record, 'access_changed', 'Role set to '.$record->describe().' by admin')),
                DeleteAction::make()
                    ->label('Remove')
                    ->before(function (ParticipantAccess $record, Action $action): void {
                        if ($this->isOwner($record)) {
                            $this->block($action, "The participant's owner can't be removed.", 'Change the owner on the participant first.');
                        }
                        if ($this->isLastManager($record)) {
                            $this->block($action, 'This is the last Manager.', 'Make another person a Manager first, then change or remove this one.');
                        }
                    })
                    ->after(fn (ParticipantAccess $record) => $this->logChange($record, 'access_revoked', 'Access removed by admin')),
            ]);
    }

    /** Managers always have Edit Profile. */
    public static function normaliseData(array $data): array
    {
        $data['can_edit'] = ($data['role'] ?? null) === Roles::MANAGER || ! empty($data['can_edit']);

        return $data;
    }

    protected function isOwner(ParticipantAccess $record): bool
    {
        /** @var Participant $participant */
        $participant = $this->getOwnerRecord();

        return (int) $participant->owner_user_id === (int) $record->user_id;
    }

    protected function isLastManager(ParticipantAccess $record): bool
    {
        if ($record->role !== Roles::MANAGER) {
            return false;
        }

        return ! ParticipantAccess::query()
            ->where('participant_id', $record->participant_id)
            ->whereKeyNot($record->getKey())
            ->where('role', Roles::MANAGER)
            ->exists();
    }

    protected function block(Action $action, string $title, string $body): void
    {
        Notification::make()->title($title)->body($body)->danger()->send();

        $action->halt();
    }

    protected function logChange(ParticipantAccess $record, string $action, string $detail): void
    {
        /** @var Participant $participant */
        $participant = $this->getOwnerRecord();

        app(AccessLogger::class)->log($participant, $action, null, 'admin', $detail.' (user #'.$record->user_id.')');
    }
}
