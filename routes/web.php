<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RsvpController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SocialEventController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FeedController::class, 'index'])->name('feed');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::post('/login/link', [MagicLinkController::class, 'store'])->middleware('throttle:5,1')->name('login.link');
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback']);
});

// Works whether or not someone is already signed in.
Route::get('/login/link/{token}', [MagicLinkController::class, 'show'])->middleware('throttle:20,1')->name('login.magic');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/events/new', [SocialEventController::class, 'create'])->name('events.create');
    Route::post('/events', [SocialEventController::class, 'store'])->name('events.store');
    Route::get('/e/{event}/edit', [SocialEventController::class, 'edit'])->name('events.edit');
    Route::put('/e/{event}', [SocialEventController::class, 'update'])->name('events.update');
    Route::delete('/e/{event}', [SocialEventController::class, 'destroy'])->name('events.destroy');

    Route::post('/e/{event}/rsvp', [RsvpController::class, 'store'])->name('events.rsvp');
    Route::delete('/e/{event}/rsvp', [RsvpController::class, 'destroy'])->name('events.unrsvp');

    Route::post('/people/{user}/follow', [FollowController::class, 'store'])->name('people.follow');
    Route::delete('/people/{user}/follow', [FollowController::class, 'destroy'])->name('people.unfollow');
});

// Public pages. Private events are reachable by anyone with the link but never listed.
Route::get('/e/{event}', [SocialEventController::class, 'show'])->name('events.show');
Route::get('/e/{event}/route.gpx', [SocialEventController::class, 'gpx'])->name('events.gpx');
Route::get('/e/{event}/calendar.ics', [SocialEventController::class, 'ics'])->name('events.ics');
Route::get('/people/{user}', [ProfileController::class, 'show'])->name('people.show');
