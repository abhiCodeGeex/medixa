<?php

namespace App\Filament\Resources\Medixa\Participants\RelationManagers;

use App\Filament\Resources\Medixa\Concerns\ListsPendingInvitations;
use Filament\Resources\RelationManagers\RelationManager;

/** Invitations to this participant that have not been accepted yet. */
class PendingInvitationsRelationManager extends RelationManager
{
    use ListsPendingInvitations;

    protected static string $relationship = 'invitations';

    protected static ?string $title = 'Pending invitations';

    protected static ?string $modelLabel = 'invitation';
}
