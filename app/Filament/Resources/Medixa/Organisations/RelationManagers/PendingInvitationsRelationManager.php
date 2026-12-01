<?php

namespace App\Filament\Resources\Medixa\Organisations\RelationManagers;

use App\Filament\Resources\Medixa\Concerns\ListsPendingInvitations;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Builder;

/** Team invitations to this organisation that have not been accepted yet. */
class PendingInvitationsRelationManager extends RelationManager
{
    use ListsPendingInvitations;

    protected static string $relationship = 'invitations';

    protected static ?string $title = 'Pending invitations';

    protected static ?string $modelLabel = 'invitation';

    // Team invitations only; invitations to a single participant are listed on that participant.
    protected function scopeInvitations(Builder $query): Builder
    {
        return $query->whereNull('participant_id');
    }
}
