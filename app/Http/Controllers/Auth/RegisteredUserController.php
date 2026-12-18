<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($validated);

        Auth::login($user);
        $request->session()->regenerate();

        try {
            $user->sendEmailVerificationNotification();
            $status = 'Akun berhasil dibuat. Silakan verifikasi email sebelum memesan tiket.';
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Email verification delivery failed.', [
                'user_id' => $user->id,
                'exception' => $exception,
            ]);
            $status = 'Akun berhasil dibuat, tetapi email verifikasi gagal dikirim. Coba kirim ulang dari halaman verifikasi.';
        }

        return to_route('verification.notice')->with('status', $status);
    }
}
