<?php

namespace Database\Factories;

use App\Models\Concert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Concert>
 */
class ConcertFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $concert = config('concerts.pestapora');

        return [
            'slug' => fake()->unique()->slug(),
            'label' => $concert['label'],
            'title' => $concert['title'],
            'event_date' => $concert['date'],
            'editable_until' => now()->addYear(),
            'venue' => $concert['venue'],
            'regular_price' => $concert['prices']['regular'],
            'vip_price' => $concert['prices']['vip'],
            'is_active' => true,
        ];
    }
}
