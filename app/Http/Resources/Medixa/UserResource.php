<?php

namespace App\Http\Resources\Medixa;

use App\Models\User;
use App\Services\Medixa\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'email_verified' => $this->email_verified_at !== null,
            'two_factor_enabled' => app(TwoFactor::class)->isEnabled($this->resource),
        ];
    }
}
