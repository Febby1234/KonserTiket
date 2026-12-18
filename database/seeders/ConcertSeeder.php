<?php

namespace Database\Seeders;

use App\Models\Concert;
use Illuminate\Database\Seeder;

class ConcertSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (config('concerts') as $slug => $details) {
            Concert::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $details['title'],
                    'event_date' => $details['date'],
                    'venue' => $details['venue'],
                    'regular_price' => $details['prices']['regular'],
                    'vip_price' => $details['prices']['vip'],
                    'is_active' => true,
                ],
            );
        }
    }
}
