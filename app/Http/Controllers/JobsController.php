<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Services\Jobs\UrlJobSource;
use Illuminate\Http\Request;

class JobsController extends Controller
{
    public function index(Request $request)
    {
        $jobs = JobListing::query()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('app.jobs.index', compact('jobs'));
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
