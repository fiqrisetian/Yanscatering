<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'source' => 'whatsapp',
            'order_date' => now()->toDateString(),
            'event_date' => now()->addDays(30)->toDateString(),
            'event_location' => fake()->address(),
            'status' => 'baru',
            'total_amount' => 0,
        ];
    }
}
