<?php

namespace App\Models\Medixa;

use App\Models\User;
use App\Services\Medixa\Roles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganisationMember extends Model
{
    protected $table = 'medixa_organisation_members';

    protected $fillable = ['organisation_id', 'user_id', 'role', 'can_edit', 'added_by'];

    protected function casts(): array
    {
        return ['can_edit' => 'boolean'];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'organisation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function roleLabel(): string
    {
        return Roles::label($this->role);
    }

    /** "Carer" or "Carer · Edit Profile". */
    public function describe(): string
    {
        return Roles::describe($this->role, (bool) $this->can_edit);
    }
}
