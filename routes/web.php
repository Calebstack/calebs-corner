<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::view('/login', 'auth.login')->middleware('guest')->name('login');
Route::post('/login', LoginController::class)->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

Route::view('/', 'public.home')->name('public.home');
Route::view('/about', 'public.about')->name('public.about');

Route::middleware('auth')->group(function () {
    Route::view('/home', 'app.home')->name('home');
});

