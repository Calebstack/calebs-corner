<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\StoredFile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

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

    public function exportPdf(Request $request)
    {
        $leads = Lead::whereIn('id', $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'])->get();
        $pdf = Pdf::loadView('pdf.leads', compact('leads'));
        $path = 'exports/leads-'.now()->format('YmdHis').'.pdf';
        Storage::disk('local')->put($path, $pdf->output());
        StoredFile::create(['name' => basename($path), 'path' => $path, 'mime' => 'application/pdf', 'size' => Storage::disk('local')->size($path), 'source' => 'lead_export']);
        return Storage::disk('local')->download($path, basename($path));
    }

    public function searchOsm(Request $request)
    {
        $data = $request->validate(['city' => ['required', 'string', 'max:120'], 'category' => ['required', 'string', 'max:120']]);
        $cacheKey = 'osm-search:'.md5(strtolower($data['city'].'|'.$data['category']));
        $leads = Cache::remember($cacheKey, now()->addDay(), function () use ($data) {
            usleep(1100000);
            $geo = Http::withHeaders(['User-Agent' => 'CalebsCorner/1.0'])->timeout(20)->get('https://nominatim.openstreetmap.org/search', ['q' => $data['city'], 'format' => 'json', 'limit' => 1])->throw()->json();
            if (!isset($geo[0])) return [];
            $lat = (float) $geo[0]['lat']; $lon = (float) $geo[0]['lon'];
            $query = '[out:json][timeout:25];nwr["name"]["'.str_replace('"', '', $data['category']).'"~".",i](around:15000,'.($lat).','.($lon).');out center;';
            $response = Http::withHeaders(['User-Agent' => 'CalebsCorner/1.0'])->timeout(30)->asForm()->post('https://overpass-api.de/api/interpreter', ['data' => $query]);
            if (!$response->successful()) return [];
            return collect($response->json('elements', []))->filter(fn ($e) => isset($e['tags']['name']) && !isset($e['tags']['website']) && !isset($e['tags']['contact:website']) && !isset($e['tags']['url']))->take(100)->map(fn ($e) => [
                'business_name' => $e['tags']['name'],
                'niche' => $data['category'],
                'source' => 'osm',
                'osm_id' => (string) ($e['id'] ?? ''),
                'city' => $data['city'],
                'address' => $e['tags']['addr:full'] ?? null,
                'phone' => $e['tags']['phone'] ?? $e['tags']['contact:phone'] ?? null,
            ])->all();
        });
        foreach ($leads as $lead) {
            Lead::firstOrCreate(['source' => 'osm', 'osm_id' => $lead['osm_id']], $lead);
        }
        return back()->with('success', count($leads).' OSM candidates checked; OpenStreetMap data is incomplete, so verify “no website listed”.');
    }
}
