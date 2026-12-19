<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Services\Jobs\JobSearchService;
use App\Services\Jobs\UrlJobSource;
use Illuminate\Http\Request;

class JobsController extends Controller
{
    public function index(Request $request)
    {
        $jobs = JobListing::query()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->q, fn ($q, $term) => $q->where(function ($sub) use ($term) {
                $sub->where('title', 'like', "%{$term}%")
                    ->orWhere('company', 'like', "%{$term}%")
                    ->orWhere('location', 'like', "%{$term}%")
                    ->orWhere('notes', 'like', "%{$term}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('app.jobs.index', compact('jobs'));
    }

    public function search(Request $request, JobSearchService $search)
    {
        $data = $request->validate([
            'keywords' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'remote_only' => ['nullable', 'boolean'],
            'source' => ['nullable', 'in:all,remotive,jobicy,arbeitnow,serper,tavily'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $result = $search->search(
            $data['keywords'],
            $data['location'] ?? null,
            $request->boolean('remote_only'),
            $data['source'] ?? 'all',
            30,
            $request->boolean('refresh')
        );

        $savedUrls = JobListing::pluck('url')
            ->map(fn ($url) => strtolower(rtrim((string) $url, '/')))
            ->flip();

        $jobs = array_map(function (array $job) use ($savedUrls) {
            $job['already_saved'] = $savedUrls->has(strtolower(rtrim((string) $job['url'], '/')));

            return $job;
        }, $result['jobs']);

        return response()->json([
            'ok' => true,
            'jobs' => $jobs,
            'sources' => $result['sources'],
            'errors' => $result['errors'],
            'cached' => $result['cached'],
        ]);
    }

    public function import(Request $request)
    {
        $data = $request->validate([
            'jobs' => ['required', 'array', 'min:1'],
            'jobs.*.title' => ['required', 'string', 'max:255'],
            'jobs.*.company' => ['nullable', 'string', 'max:255'],
            'jobs.*.url' => ['required', 'url', 'max:1000'],
            'jobs.*.location' => ['nullable', 'string', 'max:255'],
            'jobs.*.source' => ['nullable', 'string', 'max:60'],
            'jobs.*.salary' => ['nullable', 'string', 'max:120'],
            'jobs.*.job_type' => ['nullable', 'string', 'max:80'],
            'jobs.*.summary' => ['nullable', 'string', 'max:5000'],
        ]);

        $existing = JobListing::pluck('url')
            ->map(fn ($url) => strtolower(rtrim((string) $url, '/')))
            ->flip();

        $saved = 0;
        $skipped = 0;

        foreach ($data['jobs'] as $item) {
            $url = trim((string) $item['url']);
            $key = strtolower(rtrim($url, '/'));
            if ($existing->has($key)) {
                $skipped++;

                continue;
            }

            $meta = array_filter([
                ! empty($item['job_type']) ? 'Type: '.$item['job_type'] : null,
                ! empty($item['salary']) ? 'Salary: '.$item['salary'] : null,
            ]);
            $notes = trim(implode(' · ', $meta).($meta && ! empty($item['summary']) ? "\n\n" : '').($item['summary'] ?? ''));

            JobListing::create([
                'title' => trim((string) $item['title']),
                'company' => trim((string) ($item['company'] ?? '')) ?: 'Unknown Company',
                'url' => $url,
                'source' => trim((string) ($item['source'] ?? '')) ?: 'job_search',
                'location' => trim((string) ($item['location'] ?? '')) ?: null,
                'status' => 'saved',
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $existing->put($key, true);
            $saved++;
        }

        $msg = "Saved {$saved} job(s)".($skipped > 0 ? " ({$skipped} already saved)." : '.');

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'saved' => $saved, 'skipped' => $skipped, 'message' => $msg]);
        }

        return back()->with('success', $msg);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:1000'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'in:saved,applied,interview,offer,rejected'],
        ]);

        JobListing::create([
            ...$data,
            'source' => 'manual',
            'status' => $data['status'] ?? 'saved',
        ]);

        return back()->with('success', 'Job saved.');
    }

    public function extractFromUrl(Request $request, UrlJobSource $source)
    {
        $url = $request->validate(['url' => ['required', 'url', 'max:1000']])['url'];

        try {
            $extracted = $source->fetch($url);
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not extract job details: '.$e->getMessage());
        }

        JobListing::create([
            'title' => $extracted['title'] ?: 'Untitled Role',
            'company' => $extracted['company'] ?: 'Unknown Company',
            'url' => $url,
            'source' => $extracted['source'],
            'location' => $extracted['location'],
            'status' => 'saved',
            'notes' => $extracted['description'],
        ]);

        return back()->with('success', 'Job extracted and saved.');
    }

    public function update(Request $request, JobListing $job)
    {
        $data = $request->validate([
            'status' => ['required', 'in:saved,applied,interview,offer,rejected'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if ($data['status'] === 'applied' && ! $job->applied_at) {
            $data['applied_at'] = now();
        }

        $job->update($data);

        return back()->with('success', 'Job updated.');
    }

    public function destroy(JobListing $job)
    {
        $job->delete();

        return back()->with('success', 'Job deleted.');
    }
}
