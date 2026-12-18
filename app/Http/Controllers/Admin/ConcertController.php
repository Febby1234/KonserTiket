<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Concert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConcertController extends Controller
{
    public function index(): View
    {
        return view('admin.concerts.index', [
            'concerts' => Concert::query()->orderByDesc('id')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.concerts.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Concert::create($this->validatedAttributes($request));

        return to_route('admin.concerts.index')->with('status', 'Konser berhasil ditambahkan.');
    }

    public function edit(Concert $concert): View
    {
        return view('admin.concerts.edit', ['concert' => $concert]);
    }

    public function update(Request $request, Concert $concert): RedirectResponse
    {
        $concert->update($this->validatedAttributes($request, $concert));

        return to_route('admin.concerts.index')->with('status', 'Konser berhasil diperbarui.');
    }

    public function destroy(Concert $concert): RedirectResponse
    {
        $concert->delete();

        return to_route('admin.concerts.index')->with('status', 'Konser berhasil dihapus.');
    }

    /**
     * @return array<string, bool|int|string>
     */
    private function validatedAttributes(Request $request, ?Concert $concert = null): array
    {
        return $request->validate([
            'slug' => [
                'required',
                'string',
                'max:120',
                'alpha_dash:ascii',
                Rule::unique('concerts', 'slug')->ignore($concert?->id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'event_date' => ['required', 'string', 'max:100'],
            'venue' => ['required', 'string', 'max:255'],
            'regular_price' => ['required', 'integer', 'min:1', 'max:999999999'],
            'vip_price' => ['required', 'integer', 'min:1', 'max:999999999'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
