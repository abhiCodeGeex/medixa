<?php

namespace Database\Factories\Medixa;

use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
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
            'owner_user_id' => User::factory()->portal(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-80 years', '-5 years')->format('Y-m-d'),
            'status' => 'active',
            'id_type' => 'qr_nfc',
            'id_active' => true,
        ];
    }

    /** Owner gets level 4 (manager) on create - same as the real create flow. */
    public function configure(): static
    {
        return $this->afterCreating(function (Participant $participant): void {
            ParticipantAccess::query()->firstOrCreate(
                ['participant_id' => $participant->id, 'user_id' => $participant->owner_user_id],
                ['level' => (int) config('medixa.manage_level', 4)],
            );
        });
    }
}
