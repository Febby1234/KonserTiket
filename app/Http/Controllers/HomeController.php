<?php

namespace App\Http\Controllers;

use App\Models\Concert;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): View
    {
        $concerts = Concert::available()
            ->orderBy('editable_until')
            ->orderBy('slug')
            ->get()
            ->mapWithKeys(fn (Concert $concert): array => [
                $concert->slug => [
                    'label' => $concert->label,
                    'title' => $concert->title,
                    'date' => $concert->event_date,
                    'editable_until' => $concert->editable_until->toIso8601String(),
                    'venue' => $concert->venue,
                    'prices' => [
                        'regular' => $concert->regular_price,
                        'vip' => $concert->vip_price,
                    ],
                ],
            ])
            ->all();

        return view('home', ['concerts' => $concerts]);
    }
}
