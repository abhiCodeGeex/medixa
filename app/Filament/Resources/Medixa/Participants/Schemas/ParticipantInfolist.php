<?php

namespace App\Filament\Resources\Medixa\Participants\Schemas;

use App\Filament\Resources\Medixa\Owners\OwnerResource;
use App\Models\Medixa\Participant;
use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Account and ID facts only: no section data, no care notes. */
class ParticipantInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Patient')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('full_name')->label('Name'),
                        TextEntry::make('date_of_birth')->label('Date of birth')->date('d/m/Y')->placeholder('-'),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => (string) config('medixa.statuses.'.$state, $state))
                            ->color(fn (?string $state): string => ParticipantStatus::color($state)),
                        TextEntry::make('owner_label')
                            ->label('Owner')
                            ->state(fn (Participant $record): string => $record->owner
                                ? $record->owner->name.($record->owner->business_name ? ' - '.$record->owner->business_name : '').' ('.$record->owner->email.')'
                                : '-')
                            ->url(fn (Participant $record): ?string => $record->owner?->isCareOwner()
                                ? OwnerResource::getUrl('view', ['record' => $record->owner])
                                : null),
                        TextEntry::make('users_label')
                            ->label('Users')
                            ->state(fn (Participant $record): array => $record->users()->orderBy('name')->get()
                                ->map(fn ($u): string => $u->name.' ('.$u->email.') – '.$u->careRoleLabel().($u->can_edit ? ', Edit Profile' : ''))
                                ->all())
                            ->listWithLineBreaks()
                            ->placeholder('No users assigned')
                            ->columnSpan(2),
                        TextEntry::make('created_at')->label('Created')->dateTime('d/m/Y H:i'),
                        TextEntry::make('deleted_at')->label('Archived')->dateTime('d/m/Y H:i')
                            ->visible(fn (Participant $record): bool => $record->trashed()),
                    ]),
                Section::make('Users')
                    ->description('The owner\'s users who can open this patient, with their role and Edit Profile.')
                    ->schema([
                        TextEntry::make('assigned_users')
                            ->hiddenLabel()
                            ->state(fn (Participant $record): array => $record->users()->orderBy('name')->get()
                                ->map(fn (User $user): string => ParticipantForm::userLabel($user))
                                ->all())
                            ->listWithLineBreaks()
                            ->placeholder('No users assigned'),
                    ]),
                Section::make('ID')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('id_type')
                            ->label('ID type')
                            ->formatStateUsing(fn (?string $state): string => (string) config('medixa.id_types.'.$state, $state)),
                        IconEntry::make('id_active')->label('ID active')->boolean(),
                        TextEntry::make('last_accessed_at')->label('Last accessed')->dateTime('d/m/Y H:i')->placeholder('Never'),
                    ]),
            ]);
    }
}
