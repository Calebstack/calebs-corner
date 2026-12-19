<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AssistantController;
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
    Route::get('/home', [AssistantController::class, 'index'])->name('home');
    Route::post('/assistant/messages', [AssistantController::class, 'store'])->middleware('throttle:20,1')->name('assistant.messages');
    Route::get('/chats/{conversation}', [AssistantController::class, 'show'])->name('chats.show');
    Route::patch('/chats/{conversation}', [AssistantController::class, 'update'])->name('chats.update');
    Route::delete('/chats/{conversation}', [AssistantController::class, 'destroy'])->name('chats.destroy');
});

