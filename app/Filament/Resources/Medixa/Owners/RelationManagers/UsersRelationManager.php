<?php

namespace App\Filament\Resources\Medixa\Owners\RelationManagers;

use App\Filament\Resources\Medixa\Owners\AccountStatus;
use App\Filament\Resources\Medixa\Owners\OwnerResource;
use App\Models\Medixa\Invitation;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\CareAccounts;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * The owner's users (docs/owners-patients-spec.md, section 2): name, email, role, Edit Profile and
 * the owner's patients they can open. All changes go through CareAccounts (it sends the emails).
 * Pending invites show here as status "Invited".
 */
class UsersRelationManager extends RelationManager
{
    protected static string $relationship = 'careUsers';

    protected static ?string $title = 'Users';

    protected static ?string $modelLabel = 'user';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return OwnerResource::canViewAny();
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    protected function owner(): User
    {
        /** @var User $owner */
        $owner = $this->getOwnerRecord();

        return $owner;
    }

    /** @return array<int, string> the owner's patients */
    protected function patientOptions(): array
    {
        return Participant::query()
            ->where('owner_user_id', $this->owner()->getKey())
            ->orderBy('last_name')->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name'])
            ->mapWithKeys(fn (Participant $p): array => [$p->id => $p->full_name])
            ->all();
    }

    /** @return list<\Filament\Schemas\Components\Component> */
    protected function userFields(bool $creating): array
    {
        return [
            TextInput::make('name')
                ->required()
                ->maxLength(255)
                ->disabled(fn (?User $record): bool => ! $creating && $record !== null && ! $record->hasPendingCareInvitation())
                ->helperText($creating ? null : 'The user sets their own name once they have accepted the invitation.'),
            TextInput::make('email')
                ->email()
                ->required()
                ->maxLength(255)
                ->visible($creating)
                ->helperText('They get an email to set their password (link valid '.Invitation::VALID_DAYS.' days).'),
            Select::make('role')
                ->options((array) config('medixa.roles', []))
                ->required()
                ->helperText('Applies to all their patients.'),
            Toggle::make('can_edit')
                ->label('Edit Profile')
                ->helperText('May add, change and remove information in the sections their role can see, and update the photo.'),
            Select::make('patients')
                ->label('Patients')
                ->multiple()
                ->searchable()
                ->preload()
                ->options(fn (): array => $this->patientOptions())
                ->helperText('The patients of this owner the user can open.'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->select('users.*')
                ->selectSub(AccountStatus::pendingInvitesSubquery(), 'pending_invites')
                ->with('assignedPatients:id,first_name,last_name'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable()->sortable()->copyable(),
                TextColumn::make('care_role')
                    ->label('Role')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => (string) config('medixa.roles.'.$state, ucfirst((string) $state))),
                IconColumn::make('can_edit')->label('Edit Profile')->boolean(),
                TextColumn::make('patients')
                    ->label('Patients')
                    ->state(fn (User $record): array => $record->assignedPatients
                        ->sortBy(fn (Participant $p): string => $p->last_name.' '.$p->first_name)
                        ->map(fn (Participant $p): string => $p->full_name)
                        ->values()->all())
                    ->listWithLineBreaks()
                    ->placeholder('None'),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (User $record): string => AccountStatus::label(AccountStatus::of($record)))
                    ->color(fn (User $record): string => AccountStatus::color(AccountStatus::of($record))),
            ])
            ->filters([
                SelectFilter::make('care_role')->label('Role')->options((array) config('medixa.roles', [])),
            ])
            ->headerActions([
                Action::make('newUser')
                    ->label('New user')
                    ->icon('heroicon-o-user-plus')
                    ->modalHeading('New user')
                    ->modalSubmitActionLabel('Create and send invitation')
                    ->schema($this->userFields(true))
                    ->action(function (array $data, Action $action): void {
                        try {
                            [, $message] = app(CareAccounts::class)->createUser($this->owner(), [
                                'name' => (string) $data['name'],
                                'email' => (string) $data['email'],
                                'role' => (string) $data['role'],
                                'can_edit' => (bool) ($data['can_edit'] ?? false),
                                'patients' => (array) ($data['patients'] ?? []),
                            ], auth()->user());
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                            $action->halt();
                        }

                        Notification::make()->title($message)->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('editUser')
                    ->label('Edit')
                    ->icon('heroicon-o-pencil-square')
                    ->modalHeading(fn (User $record): string => 'Edit '.$record->name)
                    ->fillForm(fn (User $record): array => [
                        'name' => $record->name,
                        'role' => $record->care_role,
                        'can_edit' => (bool) $record->can_edit,
                        'patients' => $record->assignedPatients()->pluck('medixa_participants.id')->map(fn ($id): string => (string) $id)->all(),
                    ])
                    ->schema($this->userFields(false))
                    ->action(function (User $record, array $data, Action $action): void {
                        try {
                            app(CareAccounts::class)->updateUser($this->owner(), $record, [
                                'name' => $data['name'] ?? null,
                                'role' => (string) $data['role'],
                                'can_edit' => (bool) ($data['can_edit'] ?? false),
                                'patients' => array_map('intval', (array) ($data['patients'] ?? [])),
                            ]);
                        } catch (InvalidArgumentException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                            $action->halt();
                        }

                        Notification::make()->title('User updated.')->success()->send();
                    }),
                Action::make('resendInvite')
                    ->label('Resend invite')
                    ->icon('heroicon-o-envelope')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription(fn (User $record): string => 'Emails '.$record->email.' a new link to set their password. The old link stops working.')
                    ->visible(fn (User $record): bool => AccountStatus::of($record) === AccountStatus::INVITED)
                    ->action(function (User $record): void {
                        app(CareAccounts::class)->resend($record, auth()->user());

                        Notification::make()->title('Invitation sent again to '.$record->email.'.')->success()->send();
                    }),
                Action::make('removeUser')
                    ->label('Remove')
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => 'Remove '.$record->name.'?')
                    ->modalDescription('All their access to this owner\'s patients goes. Their past care notes stay, signed with their name.')
                    ->action(function (User $record): void {
                        app(CareAccounts::class)->removeUser($this->owner(), $record);

                        Notification::make()->title($record->name.' removed.')->success()->send();
                    }),
            ]);
    }
}
