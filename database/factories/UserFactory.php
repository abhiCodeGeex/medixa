<?php

namespace Database\Factories;

use App\Enums\AdminRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'admin_role' => AdminRole::SuperAdmin,
            'remember_token' => Str::random(10),
        ];
    }

    public function portal(): static
    {
        return $this->state(fn (): array => [
            'admin_role' => null,
            'user_type' => \App\Enums\UserType::Portal,
        ]);
    }

    /** Mavira Health owner account. */
    public function owner(): static
    {
        return $this->portal()->state(fn (): array => ['care_account' => User::CARE_OWNER]);
    }

    /** Mavira Health user of an owner, with a role and "Edit Profile". */
    public function careUser(User $owner, string $role = 'carer', bool $canEdit = false): static
    {
        return $this->portal()->state(fn (): array => [
            'care_account' => User::CARE_USER,
            'owner_id' => $owner->id,
            'care_role' => $role,
            'can_edit' => $canEdit,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
