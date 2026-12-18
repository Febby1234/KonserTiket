<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SupabaseAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return to_route('home');
        }

        return view('auth.verify-email', [
            'email' => session('verification_email', $request->session()->get('supabase_pending_email', $request->query('email'))),
        ]);
    }

    public function send(Request $request, SupabaseAuthService $auth): RedirectResponse
    {
        $email = $request->input('email') ?: $request->session()->get('supabase_pending_email') ?: $request->user()?->email;
        $data = validator(['email' => $email], ['email' => ['required', 'email', 'max:254']])->validate();

        try {
            $response = $auth->resend($data['email'], $request->getSchemeAndHttpHost().route('supabase.callback', [], false));
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('verification_email', $data['email'])->with('status', 'Supabase Auth tidak tersedia. Coba lagi setelah layanan pulih.');
        }

        if (! $response->successful()) {
            Log::warning('Supabase verification resend failed.', [
                'status' => $response->status(),
                'message' => $response->json('msg') ?? $response->json('message'),
            ]);

            return back()->with('verification_email', $data['email'])->with('status', 'Email verifikasi gagal dikirim. Periksa SMTP dan pengaturan Supabase Auth.');
        }

        $request->session()->put('supabase_pending_email', $data['email']);

        return back()->with('verification_email', $data['email'])->with('status', 'Jika akun dapat diverifikasi, tautan baru akan dikirim.');
    }
}
