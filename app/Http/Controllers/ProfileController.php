<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SupabaseAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request, SupabaseAuthService $supabase): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $emailChanged = $validated['email'] !== $user->email;
        $attributes = ['data' => ['name' => $validated['name']]];
        if ($emailChanged) {
            $attributes['email'] = $validated['email'];
        }
        if (filled($validated['password'] ?? null)) {
            $attributes['password'] = $validated['password'];
        }

        try {
            $token = $this->refreshAccessToken($request, $supabase);
            $response = $supabase->updateUser($token, $attributes);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors(['email' => 'Profil Supabase tidak dapat diperbarui. Masuk kembali lalu coba lagi.']);
        }

        if (! $response->successful()) {
            return back()->withInput()->withErrors(['email' => 'Supabase menolak perubahan profil. Periksa email dan kata sandi baru.']);
        }

        $user->name = $validated['name'];
        $user->save();

        if ($emailChanged) {
            $request->session()->put('supabase_pending_email', $validated['email']);
            return to_route('profile.show')->with('status', 'Supabase mengirim tautan konfirmasi perubahan email. Email lama tetap aktif sampai konfirmasi selesai.');
        }

        return to_route('profile.show')->with('status', 'Profil berhasil diperbarui.');
    }

    public function destroy(Request $request, SupabaseAuthService $supabase): RedirectResponse
    {
        $validated = $request->validate(['password' => ['required', 'string']]);
        /** @var User $user */
        $user = $request->user();

        try {
            $confirmation = $supabase->signIn($user->email, $validated['password']);
            if (! $confirmation->successful()) {
                return back()->withErrors(['password' => 'Kata sandi Supabase tidak cocok.']);
            }

            $deleted = $supabase->deleteUser((string) $user->supabase_user_id);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->with('status', 'Penghapusan akun memerlukan SUPABASE_SERVICE_ROLE_KEY yang hanya disimpan di server.');
        }

        if (! $deleted->successful()) {
            return back()->with('status', 'Akun Supabase tidak dapat dihapus. Periksa konfigurasi kunci admin.');
        }

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('status', 'Akun dan data pesanan terkait berhasil dihapus.');
    }

    private function refreshAccessToken(Request $request, SupabaseAuthService $supabase): string
    {
        $refresh = $request->session()->get('supabase_refresh_token');
        if (! is_string($refresh) || $refresh === '') {
            abort(401, 'Sesi Supabase habis. Masuk kembali.');
        }

        $response = $supabase->refresh($refresh);
        if (! $response->successful() || ! is_string($response->json('access_token'))) {
            abort(401, 'Sesi Supabase habis. Masuk kembali.');
        }

        $request->session()->put('supabase_access_token', $response->json('access_token'));
        $request->session()->put('supabase_refresh_token', $response->json('refresh_token'));
        return $response->json('access_token');
    }
}
