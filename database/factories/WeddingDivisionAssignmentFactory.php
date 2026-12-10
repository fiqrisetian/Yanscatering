<?php

namespace Database\Factories;

use App\Models\WeddingDivisionAssignment;
use App\Models\WeddingEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeddingDivisionAssignment>
 */
class WeddingDivisionAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wedding_event_id' => WeddingEvent::factory(),
            'name' => fake()->randomElement(['Catering', 'Dekorasi', 'Dokumentasi']),
            'leader_name' => fake()->name(),
            'leader_phone' => fake()->phoneNumber(),
            'responsibilities' => fake()->sentence(),
        ];
    }
}
