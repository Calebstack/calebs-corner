<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use Illuminate\Http\Request;

class LeadsController extends Controller
{
    public function index(Request $request)
    {
        $leads = Lead::query()
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->city, fn ($q, $city) => $q->where('city', 'like', "%{$city}%"))
            ->when($request->search, fn ($q, $search) => $q->where('business_name', 'like', "%{$search}%"))
            ->latest()->paginate(20)->withQueryString();
        return view('app.leads.index', compact('leads'));
    }
    public function store(Request $request)
    {
        $data = $request->validate(['business_name' => ['required', 'string', 'max:255'], 'niche' => ['nullable', 'string'], 'email' => ['nullable', 'email'], 'phone' => ['nullable', 'string'], 'website' => ['nullable', 'url'], 'yelp_url' => ['nullable', 'url'], 'facebook_url' => ['nullable', 'url'], 'address' => ['nullable', 'string'], 'city' => ['nullable', 'string'], 'source' => ['nullable', 'in:osm,pasted_link,manual']]);
        Lead::create($data);
        return back()->with('success', 'Lead saved.');
    }
    public function show(Lead $lead)
    {
        return view('app.leads.show', compact('lead'));
    }
    public function update(Request $request, Lead $lead)
    {
        $lead->update($request->validate(['status' => ['required', 'string'], 'notes' => ['nullable', 'string']]));
        return back()->with('success', 'Lead updated.');
    }
    public function destroy(Lead $lead)
    {
        $lead->delete();
        return redirect()->route('leads.index');
    }
}
