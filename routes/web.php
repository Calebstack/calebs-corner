<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\GmailController;
use App\Http\Controllers\LeadsController;
use App\Http\Controllers\JobsController;
use App\Http\Controllers\FilesController;
use App\Http\Controllers\SettingsController;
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
    Route::get('/emails', fn () => view('app.emails.index'))->name('emails.index');
    Route::get('/leads', [LeadsController::class, 'index'])->name('leads.index');
    Route::post('/leads', [LeadsController::class, 'store'])->name('leads.store');
    Route::post('/leads/search-osm', [LeadsController::class, 'searchOsm'])->name('leads.search.osm');
    Route::post('/leads/export/pdf', [LeadsController::class, 'exportPdf'])->name('leads.export.pdf');
    Route::get('/leads/{lead}', [LeadsController::class, 'show'])->name('leads.show');
    Route::patch('/leads/{lead}', [LeadsController::class, 'update'])->name('leads.update');
    Route::delete('/leads/{lead}', [LeadsController::class, 'destroy'])->name('leads.destroy');
    Route::get('/jobs', [JobsController::class, 'index'])->name('jobs.index');
    Route::post('/jobs', [JobsController::class, 'store'])->name('jobs.store');
    Route::patch('/jobs/{job}', [JobsController::class, 'update'])->name('jobs.update');
    Route::delete('/jobs/{job}', [JobsController::class, 'destroy'])->name('jobs.destroy');
    Route::get('/files', [FilesController::class, 'index'])->name('files.index');
    Route::get('/files/{file}/download', [FilesController::class, 'download'])->name('files.download');
    Route::delete('/files/{file}', [FilesController::class, 'destroy'])->name('files.destroy');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::get('/gmail/connect', [GmailController::class, 'redirect'])->name('gmail.connect');
    Route::post('/gmail/accounts/{connectedEmail}/activate', [GmailController::class, 'activate'])->name('gmail.activate');
});

Route::get('/auth/google/callback', [GmailController::class, 'callback'])->middleware('auth')->name('gmail.callback');

