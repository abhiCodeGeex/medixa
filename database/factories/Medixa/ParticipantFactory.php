<?php

namespace Database\Factories\Medixa;

use App\Models\Medixa\Participant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Participant>
 */
class ParticipantFactory extends Factory
{
    protected $model = Participant::class;

    public function definition(): array
    {
        return [
            'owner_user_id' => User::factory()->owner(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-80 years', '-5 years')->format('Y-m-d'),
            'status' => 'active',
            'id_type' => 'qr_nfc',
            'id_active' => true,
        ];
    }
}
