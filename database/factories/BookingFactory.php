<?php

namespace Database\Factories;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $eventSlug = fake()->randomElement(array_keys(config('concerts')));
        $concert = config('concerts.'.$eventSlug);
        $ticketType = fake()->randomElement(['regular', 'vip']);
        $quantity = fake()->numberBetween(1, 5);
        $unitPrice = $concert['prices'][$ticketType];

        return [
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => fake()->numerify('08##########'),
            'event_slug' => $eventSlug,
            'event_title' => $concert['title'],
            'event_date' => $concert['date'],
            'venue' => $concert['venue'],
            'ticket_type' => $ticketType,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $unitPrice * $quantity,
            'editable_until' => Carbon::parse($concert['editable_until'])->setTimezone(config('app.timezone')),
        ];
    }
}
