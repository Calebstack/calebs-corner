<?php

use App\Http\Controllers\AssistantController;
use App\Http\Controllers\CalebQuizController;
use App\Http\Controllers\CrownScoreController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\EmailsController;
use App\Http\Controllers\FilesController;
use App\Http\Controllers\GmailController;
use App\Http\Controllers\HolidayFunController;
use App\Http\Controllers\HolidayNoteController;
use App\Http\Controllers\HolidayOrnamentController;
use App\Http\Controllers\JobsController;
use App\Http\Controllers\LeadsController;
use App\Http\Controllers\PendingActionController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\VoiceController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Public read-only landing site
Route::view('/', 'public.home')->name('public.home');
Route::view('/about', 'public.about')->name('public.about');
Route::post('/holiday-notes', [HolidayNoteController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('holiday-notes.store');
Route::get('/holiday-ornaments', [HolidayOrnamentController::class, 'index'])
    ->name('holiday-ornaments.index');
Route::post('/holiday-ornaments', [HolidayOrnamentController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('holiday-ornaments.store');
Route::get('/holiday-crown-scores', [CrownScoreController::class, 'index'])
    ->name('holiday-crown-scores.index');
Route::post('/holiday-crown-scores', [CrownScoreController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('holiday-crown-scores.store');
Route::get('/holiday-fun', [HolidayFunController::class, 'state'])
    ->name('holiday-fun.state');
Route::post('/holiday-wishes', [HolidayFunController::class, 'storeWish'])
    ->middleware('throttle:10,1')
    ->name('holiday-wishes.store');
Route::post('/holiday-cookies', [HolidayFunController::class, 'addCookie'])
    ->middleware('throttle:30,1')
    ->name('holiday-cookies.store');
Route::get('/holiday-quiz', [CalebQuizController::class, 'state'])
    ->name('holiday-quiz.state');
Route::post('/holiday-quiz', [CalebQuizController::class, 'submit'])
    ->middleware('throttle:10,1')
    ->name('holiday-quiz.submit');

// External cron trigger for sleeping hosts
Route::get('/cron/{token}', function (string $token) {
    $expected = (string) config('services.cron.token', '');
    if ($expected === '' || ! hash_equals($expected, $token)) {
        abort(404);
    }

    $repliesExit = Artisan::call('app:check-replies');
    $followupsExit = Artisan::call('app:process-followups');

    return response()->json([
        'ok' => $repliesExit === 0 && $followupsExit === 0,
        'replies_exit' => $repliesExit,
        'followups_exit' => $followupsExit,
    ]);
})->middleware('throttle:10,1')->name('cron.run');

// Single-user authentication (no registration, no password reset)
Route::view('/login', 'auth.login')->middleware('guest')->name('login');
Route::post('/login', LoginController::class)->middleware(['guest', 'throttle:5,1']);
Route::post('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');

// Authenticated workspace
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::patch('/holiday-notes/{holidayNote}/read', [HolidayNoteController::class, 'markRead'])->name('holiday-notes.read');
    Route::delete('/holiday-notes/{holidayNote}', [HolidayNoteController::class, 'destroy'])->name('holiday-notes.destroy');
    Route::get('/home', [AssistantController::class, 'index'])->name('home');
    Route::post('/assistant/messages', [AssistantController::class, 'store'])->middleware('throttle:20,1')->name('assistant.messages');
    Route::get('/assistant/attachments/{file}', [AssistantController::class, 'attachment'])->where('file', '[A-Za-z0-9._-]+')->name('assistant.attachment');
    Route::post('/voice/transcribe', [VoiceController::class, 'transcribe'])->middleware('throttle:30,1')->name('voice.transcribe');
    Route::get('/chats/{conversation}', [AssistantController::class, 'show'])->name('chats.show');
    Route::patch('/chats/{conversation}', [AssistantController::class, 'update'])->name('chats.update');
    Route::delete('/chats/{conversation}', [AssistantController::class, 'destroy'])->name('chats.destroy');

    Route::post('/pending-actions/{pendingAction}/approve', [PendingActionController::class, 'approve'])->middleware('throttle:20,1')->name('pending-actions.approve');
    Route::post('/pending-actions/{pendingAction}/reject', [PendingActionController::class, 'reject'])->middleware('throttle:20,1')->name('pending-actions.reject');

    Route::get('/emails', [EmailsController::class, 'index'])->name('emails.index');
    Route::post('/emails/ai-assist', [EmailsController::class, 'aiAssist'])->middleware('throttle:20,1')->name('emails.ai.assist');
    Route::post('/emails/draft', [EmailsController::class, 'draft'])->middleware('throttle:20,1')->name('emails.draft');
    Route::post('/emails/send', [EmailsController::class, 'queueSend'])->middleware('throttle:20,1')->name('emails.send');

    Route::get('/leads', [LeadsController::class, 'index'])->name('leads.index');
    Route::post('/leads', [LeadsController::class, 'store'])->name('leads.store');
    Route::get('/leads/osm/niches', [LeadsController::class, 'discoverOsmNiches'])->middleware('throttle:20,1')->name('leads.osm.niches');
    Route::post('/leads/osm/import', [LeadsController::class, 'importOsmNiches'])->middleware('throttle:20,1')->name('leads.osm.import');
    Route::post('/leads/search-osm', [LeadsController::class, 'searchOsm'])->middleware('throttle:15,1')->name('leads.search.osm');
    Route::post('/leads/extract-url', [LeadsController::class, 'extractFromUrl'])->middleware('throttle:15,1')->name('leads.extract.url');
    Route::post('/leads/export/pdf', [LeadsController::class, 'exportPdf'])->name('leads.export.pdf');
    Route::post('/leads/bulk-delete', [LeadsController::class, 'bulkDestroy'])->name('leads.bulk.destroy');
    Route::get('/leads/{lead}', [LeadsController::class, 'show'])->name('leads.show');
    Route::patch('/leads/{lead}', [LeadsController::class, 'update'])->name('leads.update');
    Route::post('/leads/{lead}/mark-messaged', [LeadsController::class, 'markMessaged'])->name('leads.mark.messaged');
    Route::post('/leads/{lead}/followups', [LeadsController::class, 'scheduleFollowup'])->name('leads.followups.store');
    Route::post('/leads/{lead}/generate-outreach', [LeadsController::class, 'generateOutreach'])->middleware('throttle:10,1')->name('leads.outreach.generate');
    Route::post('/leads/{lead}/queue-outreach', [LeadsController::class, 'queueOutreach'])->middleware('throttle:10,1')->name('leads.outreach.queue');
    Route::delete('/leads/{lead}', [LeadsController::class, 'destroy'])->name('leads.destroy');

    Route::get('/jobs', [JobsController::class, 'index'])->name('jobs.index');
    Route::get('/jobs/search', [JobsController::class, 'search'])->middleware('throttle:20,1')->name('jobs.search');
    Route::post('/jobs/import', [JobsController::class, 'import'])->middleware('throttle:20,1')->name('jobs.import');
    Route::post('/jobs', [JobsController::class, 'store'])->name('jobs.store');
    Route::post('/jobs/extract-url', [JobsController::class, 'extractFromUrl'])->middleware('throttle:15,1')->name('jobs.extract.url');
    Route::patch('/jobs/{job}', [JobsController::class, 'update'])->name('jobs.update');
    Route::delete('/jobs/{job}', [JobsController::class, 'destroy'])->name('jobs.destroy');

    Route::get('/files', [FilesController::class, 'index'])->name('files.index');
    Route::get('/files/{file}/download', [FilesController::class, 'download'])->name('files.download');
    Route::delete('/files/{file}', [FilesController::class, 'destroy'])->name('files.destroy');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::patch('/settings/password', [SettingsController::class, 'password'])->name('settings.password');
    Route::patch('/settings/signature', [SettingsController::class, 'signature'])->name('settings.signature');

    Route::get('/gmail/connect', [GmailController::class, 'redirect'])->name('gmail.connect');
    Route::post('/gmail/accounts/{connectedEmail}/activate', [GmailController::class, 'activate'])->name('gmail.activate');
    Route::delete('/gmail/accounts/{connectedEmail}', [GmailController::class, 'destroy'])->name('gmail.disconnect');
});

Route::get('/auth/google/callback', [GmailController::class, 'callback'])->middleware('auth')->name('gmail.callback');
