<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SupabaseAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function destroy(Request $request, SupabaseAuthService $supabase): RedirectResponse
    {
        $token = $request->session()->get('supabase_access_token');
        if (is_string($token) && $token !== '') {
            try {
                $supabase->logout($token);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('login');
    }
}
