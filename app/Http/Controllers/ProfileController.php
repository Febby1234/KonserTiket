<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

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

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:254',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $attributes = Arr::only($validated, ['name', 'email']);

        if (filled($validated['password'] ?? null)) {
            $attributes['password'] = $validated['password'];
        }

        $emailChanged = $attributes['email'] !== $user->email;

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->update($attributes);

        if ($emailChanged) {
            try {
                $user->sendEmailVerificationNotification();
                $status = 'Email akun berubah. Verifikasi alamat email barumu untuk melanjutkan.';
            } catch (TransportExceptionInterface $exception) {
                Log::warning('Email verification delivery failed.', [
                    'user_id' => $user->id,
                    'exception' => $exception,
                ]);
                $status = 'Email akun berubah, tetapi link verifikasi gagal dikirim. Coba kirim ulang dari halaman verifikasi.';
            }

            return to_route('verification.notice')->with('status', $status);
        }

        return to_route('profile.show')->with('status', 'Profil berhasil diperbarui.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        auth()->logout();
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home')->with('status', 'Akun berhasil dihapus.');
    }
}
