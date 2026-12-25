<?php

namespace App\Http\Controllers;

use App\Models\AiProviderState;
use App\Models\CalebQuizAttempt;
use App\Models\HolidayNote;
use App\Models\JobListing;
use App\Models\Lead;
use App\Models\OutreachLog;
use App\Models\PendingAction;
use App\Models\Reminder;
use App\Models\StoredFile;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $tz = 'Africa/Lagos';
        $weekAgo = now()->subDays(7);

        $stats = [
            'leads_total' => Lead::count(),
            'leads_week' => Lead::where('created_at', '>=', $weekAgo)->count(),
            'emails_sent' => OutreachLog::where('direction', 'outbound')->count(),
            'emails_week' => OutreachLog::where('direction', 'outbound')->where('sent_at', '>=', $weekAgo)->count(),
            'replies' => Lead::where('status', 'replied')->count(),
            'jobs_total' => JobListing::count(),
            'jobs_applied' => JobListing::where('status', 'applied')->count(),
            'files' => StoredFile::count(),
        ];

        $activity = collect(range(13, 0))->map(function ($i) use ($tz) {
            $day = Carbon::now($tz)->subDays($i);

            return [
                'label' => $day->format('j'),
                'date' => $day->format('M j'),
                'leads' => Lead::whereDate('created_at', $day->toDateString())->count(),
                'emails' => OutreachLog::where('direction', 'outbound')->whereDate('sent_at', $day->toDateString())->count(),
            ];
        })->all();

        $pipeline = [];
        foreach (['new', 'messaged', 'replied', 'closed'] as $status) {
            $pipeline[$status] = Lead::where('status', $status)->count();
        }

        $recent = collect()
            ->merge(Lead::latest()->limit(4)->get()->map(fn ($lead) => [
                'title' => "New lead: {$lead->business_name}",
                'meta' => $lead->created_at->diffForHumans(),
                'icon' => 'bi-geo-alt-fill',
                'tint' => 'ico-coral',
                'url' => route('leads.show', $lead),
                'at' => $lead->created_at,
            ]))
            ->merge(JobListing::latest()->limit(4)->get()->map(fn ($job) => [
                'title' => ($job->status === 'applied' ? 'Applied: ' : 'Saved job: ').$job->title,
                'meta' => $job->company.' · '.$job->created_at->diffForHumans(),
                'icon' => 'bi-briefcase-fill',
                'tint' => 'ico-blue',
                'url' => route('jobs.index'),
                'at' => $job->created_at,
            ]))
            ->merge(StoredFile::latest()->limit(3)->get()->map(fn ($file) => [
                'title' => "File exported: {$file->name}",
                'meta' => $file->created_at->diffForHumans(),
                'icon' => 'bi-folder-fill',
                'tint' => 'ico-butter',
                'url' => route('files.index'),
                'at' => $file->created_at,
            ]))
            ->sortByDesc('at')
            ->take(8)
            ->values()
            ->all();

        $providers = collect(config('ai.order'))->map(fn ($provider) => (object) [
            'provider' => $provider,
            'state' => AiProviderState::find($provider),
        ]);

        return view('app.dashboard', [
            'stats' => $stats,
            'activity' => $activity,
            'pipeline' => $pipeline,
            'recent' => $recent,
            'dueReminders' => Reminder::with('lead')->where('due_at', '<=', now())->where('status', '!=', 'done')->limit(5)->get(),
            'pendingActions' => PendingAction::where('status', 'pending')->count(),
            'providers' => $providers,
            'holidayNotes' => HolidayNote::latest()->limit(15)->get(),
            'unreadHolidayNotes' => HolidayNote::where('is_read', false)->count(),
            'quizAttempts' => CalebQuizAttempt::latest()->limit(20)->get(),
            'quizWinner' => CalebQuizAttempt::where('is_winner', true)->first(),
        ]);
    }
}
