<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(): View
    {
        $concerts = collect(config('concerts', []))
            ->filter(fn (array $concert): bool => Carbon::parse($concert['editable_until'])->isFuture())
            ->all();

        return view('home', ['concerts' => $concerts]);
    }
}
