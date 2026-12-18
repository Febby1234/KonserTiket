<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SupabaseAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupabaseAuthController extends Controller
{
    public function register(Request $request, SupabaseAuthService $auth): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $response = $auth->signUp($data['name'], $data['email'], $data['password'], $this->callbackUrl($request));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput($request->only('name', 'email'))->withErrors(['email' => 'Supabase Auth tidak tersedia. Periksa konfigurasi lalu coba lagi.']);
        }

        if (! $response->successful()) {
            $message = strtolower((string) ($response->json('msg') ?? $response->json('message')));
            $error = str_contains($message, 'already') ? 'Email sudah terdaftar. Coba masuk atau kirim ulang verifikasi.' : 'Pendaftaran Supabase Auth gagal. Periksa data dan pengaturan Auth.';

            return back()->withInput($request->only('name', 'email'))->withErrors(['email' => $error]);
        }

        $request->session()->put('supabase_pending_email', $data['email']);

        return to_route('verification.notice')->with('status', 'Periksa emailmu untuk tautan verifikasi Supabase.');
    }

    public function login(Request $request, SupabaseAuthService $auth): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        try {
            $response = $auth->signIn($data['email'], $data['password']);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Supabase Auth tidak tersedia. Periksa konfigurasi lalu coba lagi.']);
        }

        if (! $response->successful()) {
            $errorDetails = strtolower(implode(' ', array_filter([
                $response->json('msg'),
                $response->json('message'),
                $response->json('error_description'),
                $response->json('error'),
                $response->json('code'),
            ], fn (mixed $value): bool => is_string($value))));

            if (str_contains($errorDetails, 'not confirmed') || str_contains($errorDetails, 'email_not_confirmed')) {
                $request->session()->put('supabase_pending_email', $data['email']);

                return to_route('verification.notice')->with('status', 'Verifikasi emailmu sebelum masuk.');
            }

            if ($response->serverError() || $response->status() === 429) {
                $message = $response->status() === 429
                    ? 'Supabase Auth sedang membatasi percobaan. Coba lagi sebentar.'
                    : 'Supabase Auth sedang tidak tersedia. Coba lagi beberapa saat.';

                return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
            }

            $request->session()->put('supabase_pending_email', $data['email']);

            return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau kata sandi tidak cocok.']);
        }

        $payload = $response->json();
        $userResponse = $auth->user($payload['access_token'] ?? '');
        if (! $userResponse->successful()) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'Sesi Supabase tidak dapat diverifikasi. Coba masuk lagi.']);
        }
        $supabaseUser = $userResponse->json();
        if (empty($supabaseUser['email_confirmed_at'])) {
            $request->session()->put('supabase_pending_email', $data['email']);

            return to_route('verification.notice')->with('status', 'Verifikasi emailmu sebelum masuk.');
        }

        $this->startSession($request, $supabaseUser, $payload);

        return to_route('home');
    }

    public function callback(): View
    {
        return view('auth.supabase-callback', [
            'supabaseUrl' => config('services.supabase.url'),
            'supabaseKey' => config('services.supabase.key'),
        ]);
    }

    public function establishSession(Request $request, SupabaseAuthService $auth): JsonResponse
    {
        $data = $request->validate([
            'access_token' => ['required', 'string', 'max:8192'],
            'refresh_token' => ['nullable', 'string', 'max:8192'],
        ]);

        try {
            $response = $auth->user($data['access_token']);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Supabase Auth tidak merespons. Coba lagi.'], 503);
        }

        if (! $response->successful()) {
            return response()->json(['message' => 'Tautan verifikasi tidak valid atau kedaluwarsa. Minta tautan baru.'], 401);
        }
        $user = $response->json();
        if (empty($user['email_confirmed_at'])) {
            return response()->json(['message' => 'Email belum terverifikasi.'], 403);
        }

        $this->startSession($request, $user, $data);

        return response()->json(['redirect' => route('home')]);
    }

    private function startSession(Request $request, array $identity, array $tokens): void
    {
        $id = $identity['id'] ?? null;
        $email = $identity['email'] ?? null;
        abort_unless(is_string($id) && is_string($email), 401);

        $user = User::query()->where('supabase_user_id', $id)->orWhere('email', $email)->first();
        if (! $user) {
            $user = new User;
            $user->password = Str::random(64);
        }
        $user->supabase_user_id = $id;
        $user->name = $identity['user_metadata']['name'] ?? $identity['user_metadata']['full_name'] ?? $user->name ?? $email;
        $user->email = $email;
        $user->email_verified_at = now();
        $user->save();

        Auth::login($user);
        $request->session()->put('supabase_access_token', $tokens['access_token']);
        if (filled($tokens['refresh_token'] ?? null)) {
            $request->session()->put('supabase_refresh_token', $tokens['refresh_token']);
        }
        $request->session()->forget('supabase_pending_email');
        $request->session()->regenerate();
    }

    private function callbackUrl(Request $request): string
    {
        return $request->getSchemeAndHttpHost().route('supabase.callback', [], false);
    }
}
