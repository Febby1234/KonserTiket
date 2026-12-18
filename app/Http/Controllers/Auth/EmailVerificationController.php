<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return to_route('home');
        }

        return view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return to_route('home')->with('status', 'Email berhasil diverifikasi. Kamu sekarang dapat memesan tiket.');
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return to_route('home');
        }

        try {
            $user->sendEmailVerificationNotification();
            $status = 'Link verifikasi baru telah dikirim ke emailmu.';
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Email verification delivery failed.', [
                'user_id' => $user->id,
                'exception' => $exception,
            ]);
            $status = 'Email verifikasi gagal dikirim. Coba lagi setelah layanan email tersedia.';
        }

        return to_route('verification.notice')->with('status', $status);
    }
}
