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
        return response()
            ->json(Concert::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['slug', 'title', 'event_date', 'venue', 'regular_price', 'vip_price']))
            ->header('Cache-Control', 'no-store');
    }
}
