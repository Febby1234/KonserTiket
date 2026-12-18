<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class LiveConcertController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): JsonResponse
    {
        $concerts = collect(config('concerts', []))
            ->filter(fn (array $concert): bool => Carbon::parse($concert['editable_until'])->isFuture())
            ->map(function (array $concert, string $slug): array {
                return [
                    'slug' => $slug,
                    'title' => $concert['title'],
                    'event_date' => $concert['date'],
                    'venue' => $concert['venue'],
                    'regular_price' => $concert['prices']['regular'],
                    'vip_price' => $concert['prices']['vip'],
                ];
            })
            ->values();

        return response()
            ->json($concerts)
            ->header('Cache-Control', 'no-store');
    }
}
