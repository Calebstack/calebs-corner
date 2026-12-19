<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use Illuminate\Http\Request;

class JobsController extends Controller
{
    public function index()
    {
        return view('app.jobs.index', ['jobs' => JobListing::latest()->paginate(20)]);
    }
    public function store(Request $request)
    {
        $data = $request->validate(['title' => ['required','string','max:255'], 'company' => ['required','string','max:255'], 'url' => ['required','url'], 'location' => ['nullable','string'], 'notes' => ['nullable','string'], 'status' => ['nullable','string']]);
        JobListing::create($data);
        return back()->with('success', 'Job saved.');
    }
    public function update(Request $request, JobListing $job)
    {
        $data = $request->validate(['status' => ['required','string'], 'notes' => ['nullable','string']]);
        if ($data['status'] === 'applied' && !$job->applied_at) $data['applied_at'] = now();
        $job->update($data);
        return back()->with('success', 'Job updated.');
    }
    public function destroy(JobListing $job)
    {
        $job->delete();
        return back();
    }
}
