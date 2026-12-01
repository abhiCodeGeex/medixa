<?php

namespace App\Filament\Resources\Medixa\Organisations\RelationManagers;

use App\Enums\UserType;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\OrganisationMember;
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

/**
 * Organisation members and their level. The owner cannot be removed or dropped below the
 * manage level, and there must always be at least one manage-level member.
 */
class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Members';

    protected static ?string $modelLabel = 'member';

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
        return $schema->components([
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
                    table: 'medixa_organisation_members',
                    column: 'user_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('organisation_id', $this->getOwnerRecord()->getKey()),
                )
                ->validationMessages(['unique' => 'This user is already a member of this organisation.']),
            Select::make('level')
                ->options(fn (): array => static::levelOptions())
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->defaultSort('level', 'desc')
            ->columns([
                TextColumn::make('user.name')
                    ->label('User')
                    ->description(fn (OrganisationMember $record): ?string => $record->user?->email.($this->isOwner($record) ? ' - owner' : '')),
                TextColumn::make('level')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state.' - '.config('medixa.levels.'.$state, 'Level '.$state))
                    ->color(fn (int $state): string => $state >= static::manageLevel() ? 'primary' : 'gray'),
                TextColumn::make('added_by')
                    ->label('Added by')
                    ->formatStateUsing(fn ($state): string => (string) (User::query()->whereKey($state)->value('name') ?? '#'.$state))
                    ->placeholder('-'),
                TextColumn::make('created_at')->label('Since')->dateTime('d/m/Y'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Add member')
                    ->mutateDataUsing(fn (array $data): array => [...$data, 'added_by' => auth()->id()])
                    ->after(fn (OrganisationMember $record) => $this->logChange($record, 'Member added at level '.$record->level)),
                Action::make('inviteByEmail')
                    ->label('Invite by email')
                    ->icon('heroicon-o-envelope')
                    ->color('gray')
                    ->modalSubmitActionLabel('Send invitation')
                    ->modalDescription('For someone who may not have an account yet. They get an email link to create an account and join this organisation at the level you choose.')
                    ->schema([
                        TextInput::make('email')->email()->required()->maxLength(255),
                        Select::make('level')->options(fn (): array => static::levelOptions())->default(2)->required(),
                    ])
                    ->action(function (array $data, Action $action): void {
                        /** @var Organisation $organisation */
                        $organisation = $this->getOwnerRecord();
                        try {
                            $message = app(AdminInviter::class)->toOrganisation($organisation, $data['email'], (int) $data['level'], auth()->user());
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
                    ->before(function (OrganisationMember $record, array $data, Action $action): void {
                        $level = (int) ($data['level'] ?? $record->level);
                        if ($level < static::manageLevel() && $this->isOwner($record)) {
                            $this->block($action, 'The owner must stay level '.static::manageLevel().'.', 'Change the owner on the organisation first.');
                        }
                        if ($level < static::manageLevel() && $this->isLastManager($record)) {
                            $this->block($action, 'This is the last level '.static::manageLevel().' member.', 'Give another member level '.static::manageLevel().' first.');
                        }
                    })
                    ->after(fn (OrganisationMember $record) => $this->logChange($record, 'Member level set to '.$record->level)),
                DeleteAction::make()
                    ->label('Remove')
                    ->before(function (OrganisationMember $record, Action $action): void {
                        if ($this->isOwner($record)) {
                            $this->block($action, 'The owner cannot be removed.', 'Change the owner on the organisation first.');
                        }
                        if ($this->isLastManager($record)) {
                            $this->block($action, 'This is the last level '.static::manageLevel().' member.', 'Give another member level '.static::manageLevel().' first.');
                        }
                    })
                    ->after(fn (OrganisationMember $record) => $this->logChange($record, 'Member removed')),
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

    protected function isOwner(OrganisationMember $record): bool
    {
        /** @var Organisation $organisation */
        $organisation = $this->getOwnerRecord();

        return (int) $organisation->owner_user_id === (int) $record->user_id;
    }

    protected function isLastManager(OrganisationMember $record): bool
    {
        if ($record->level < static::manageLevel()) {
            return false;
        }

        return ! OrganisationMember::query()
            ->where('organisation_id', $record->organisation_id)
            ->whereKeyNot($record->getKey())
            ->where('level', '>=', static::manageLevel())
            ->exists();
    }

    protected function block(Action $action, string $title, string $body): void
    {
        Notification::make()->title($title)->body($body)->danger()->send();

        $action->halt();
    }

    protected function logChange(OrganisationMember $record, string $detail): void
    {
        app(AccessLogger::class)->log(null, 'organisation_member', null, 'admin',
            $detail.' (organisation #'.$record->organisation_id.', user #'.$record->user_id.')');
    }
}
