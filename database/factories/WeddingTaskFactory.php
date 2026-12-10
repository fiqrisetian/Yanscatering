<?php

namespace Database\Factories;

use App\Models\WeddingEvent;
use App\Models\WeddingTask;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WeddingTask>
 */
class WeddingTaskFactory extends Factory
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
            'title' => fake()->sentence(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => WeddingTask::STATUS_NOT_STARTED,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
