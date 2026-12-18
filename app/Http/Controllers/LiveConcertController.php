<?php

namespace App\Http\Controllers;

use App\Models\Concert;
use Illuminate\Http\JsonResponse;

class LiveConcertController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): JsonResponse
    {
        $concerts = Concert::available()
            ->orderBy('editable_until')
            ->orderBy('slug')
            ->get()
            ->map(function (Concert $concert): array {
                return [
                    'slug' => $concert->slug,
                    'title' => $concert->title,
                    'event_date' => $concert->event_date,
                    'venue' => $concert->venue,
                    'regular_price' => $concert->regular_price,
                    'vip_price' => $concert->vip_price,
                ];
            })
            ->values();

        return response()
            ->json($concerts)
            ->header('Cache-Control', 'no-store');
    }
}
