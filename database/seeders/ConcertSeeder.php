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
        foreach (config('concerts', []) as $slug => $concert) {
            Concert::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'label' => $concert['label'],
                    'title' => $concert['title'],
                    'event_date' => $concert['date'],
                    'editable_until' => $concert['editable_until'],
                    'venue' => $concert['venue'],
                    'regular_price' => $concert['prices']['regular'],
                    'vip_price' => $concert['prices']['vip'],
                    'is_active' => true,
                ],
            );
        }
    }
}
