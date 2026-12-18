<?php
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\SupabaseAuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LiveConcertController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/callback', [SupabaseAuthController::class, 'callback'])->name('supabase.callback');
Route::post('/auth/supabase/session', [SupabaseAuthController::class, 'establishSession'])->middleware('throttle:10,1')->name('supabase.session');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', fn () => view('auth.register'))->name('register');
    Route::post('/register', [SupabaseAuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [SupabaseAuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
});

Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('verification.send');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/concerts/live', LiveConcertController::class)->name('concerts.live');
    Route::get('/my-bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/my-bookings/{booking}/edit', [BookingController::class, 'edit'])->name('bookings.edit');
    Route::put('/my-bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::post('/bookings', [BookingController::class, 'store'])->middleware('throttle:5,1')->name('bookings.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
