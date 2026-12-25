<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Reminder;
use App\Models\StoredFile;
use App\Services\AiRouter;
use App\Services\OsmLeadSearchService;
use App\Services\WebPageFetcher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\PendingAction;

class LeadsController extends Controller
{
    public function index(Request $request)
    {
        $emailOnly = $request->has('email_only') ? $request->boolean('email_only') : true;

        $leads = Lead::query()
            ->when($emailOnly, fn ($q) => $q->whereNotNull('email')->where('email', '!=', ''))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->city, fn ($q, $city) => $q->where('city', 'like', "%{$city}%"))
            ->when($request->niche, fn ($q, $niche) => $q->where('niche', 'like', "%{$niche}%"))
            ->when($request->search, fn ($q, $search) => $q->where(function ($sub) use ($search) {
                $sub->where('business_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            }))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $locations = config('locations', []);

        return view('app.leads.index', compact('leads', 'emailOnly', 'locations'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:255'],
            'niche' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'website' => ['nullable', 'url', 'max:500'],
            'yelp_url' => ['nullable', 'url', 'max:500'],
            'facebook_url' => ['nullable', 'url', 'max:500'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'in:osm,pasted_link,manual'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        Lead::create($data);

        return back()->with('success', 'Lead saved.');
    }

    public function show(Lead $lead)
    {
        $lead->load([
            'outreachLogs' => fn ($q) => $q->with('connectedEmail')->latest('sent_at'),
            'reminders' => fn ($q) => $q->latest('due_at'),
        ]);

        $pendingOutreach = PendingAction::whereIn('type', ['send_email', 'send_followup'])
            ->where('status', 'pending')
            ->latest()
            ->get()
            ->filter(fn (PendingAction $action) => (int) ($action->payload['lead_id'] ?? 0) === $lead->id)
            ->values();

        return view('app.leads.show', compact('lead', 'pendingOutreach'));
    }

    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,messaged,replied,closed'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:60'],
            'facebook_url' => ['nullable', 'url', 'max:500'],
            'yelp_url' => ['nullable', 'url', 'max:500'],
            'website' => ['nullable', 'url', 'max:500'],
        ]);

        if ($data['status'] === 'messaged' && ! $lead->messaged_at) {
            $data['messaged_at'] = now();
        }

        $lead->update($data);

        return back()->with('success', 'Lead updated.');
    }

    public function markMessaged(Lead $lead)
    {
        $lead->update([
            'status' => 'messaged',
            'messaged_at' => $lead->messaged_at ?? now(),
        ]);

        return back()->with('success', 'Marked as messaged.');
    }

    public function scheduleFollowup(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'due_at' => ['required', 'date'],
            'type' => ['nullable', 'string', 'max:60'],
        ]);

        Reminder::create([
            'lead_id' => $lead->id,
            'due_at' => $data['due_at'],
            'type' => $data['type'] ?? 'follow_up',
            'status' => 'waiting',
        ]);

        return back()->with('success', 'Follow-up reminder scheduled.');
    }

    public function generateOutreach(Request $request, Lead $lead, AiRouter $router)
    {
        $angle = $request->validate(['angle' => ['nullable', 'string', 'max:1000']])['angle'] ?? null;
        $history = $lead->outreachLogs()->latest('sent_at')->limit(5)->get()->map(fn ($log) => "Subject: {$log->subject}\n{$log->body}")->implode("\n\n");

        $prompt = [
            [
                'role' => 'system',
                'content' => 'Write a highly specific, believable cold outreach email from Caleb (Kabnetic, web designer and full-stack developer) for the supplied business. Do NOT invent facts, ratings, reviews, awards, or customer counts not present in the supplied details. Do NOT include a sign-off signature block, contact details, portfolio URL, Calendly link, or placeholders like [Your Name] — the branded email signature is appended automatically. Keep it natural, tailored to the business and niche, and concise (under 130 words). Respond ONLY as JSON with subject and body keys.',
            ],
            [
                'role' => 'user',
                'content' => "Business: {$lead->business_name}\nNiche: {$lead->niche}\nCity: {$lead->city}\nAddress: {$lead->address}\nWebsite: {$lead->website}\nNotes: {$lead->notes}\nUser observation/angle: {$angle}\nPrior outreach:\n{$history}",
            ],
        ];

        $result = $router->extractJson($prompt);
        if (! is_array($result['result']) || empty($result['result']['subject']) || empty($result['result']['body'])) {
            return response()->json(['ok' => false, 'error' => $result['error'] ?? 'The AI could not generate a usable email.'], 502);
        }

        return response()->json([
            'ok' => true,
            'provider' => $result['provider'],
            'subject' => trim((string) $result['result']['subject']),
            'body' => trim((string) $result['result']['body']),
        ]);
    }

    public function queueOutreach(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'to' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:30000'],
            'include_signature' => ['nullable', 'boolean'],
        ]);

        PendingAction::create([
            'type' => 'send_email',
            'status' => 'pending',
            'payload' => [
                'to' => $data['to'],
                'subject' => $data['subject'],
                'body' => $data['body'],
                'lead_id' => $lead->id,
                'include_signature' => $request->boolean('include_signature', true),
            ],
        ]);

        return back()->with('success', 'Outreach queued for approval. Review and approve below before sending.');
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();

        return redirect()->route('leads.index')->with('success', 'Lead deleted.');
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        $deleted = Lead::whereIn('id', $ids)->delete();

        return back()->with('success', "Deleted {$deleted} lead(s).");
    }

    public function exportPdf(Request $request)
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'];

        $leads = Lead::whereIn('id', $ids)->orderBy('business_name')->get();
        if ($leads->isEmpty()) {
            return back()->with('error', 'Select at least one lead to export.');
        }

        $pdf = Pdf::loadView('pdf.leads', compact('leads'));
        $path = 'exports/leads-'.now()->format('YmdHis').'.pdf';
        Storage::disk('local')->put($path, $pdf->output());

        StoredFile::create([
            'name' => basename($path),
            'path' => $path,
            'mime' => 'application/pdf',
            'size' => Storage::disk('local')->size($path),
            'source' => 'lead_export',
        ]);

        return Storage::disk('local')->download($path, basename($path));
    }

    public function searchOsm(Request $request, OsmLeadSearchService $osm)
    {
        $data = $request->validate([
            'city' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:120'],
            'require_email' => ['nullable', 'boolean'],
        ]);

        $requireEmail = $request->has('require_email') ? $request->boolean('require_email') : false;
        $result = $osm->searchAndSave($data['city'], $data['category'], 10000, $requireEmail);
        if ($result['error']) {
            return back()->with('error', $result['error']);
        }

        $filterNote = $requireEmail ? ' with email' : '';

        return back()->with(
            'success',
            "Checked {$result['checked']} OSM candidate(s){$filterNote} and saved {$result['saved']} new lead(s). OpenStreetMap is incomplete — verify 'No website listed - verify'."
        );
    }

    public function discoverOsmNiches(Request $request, OsmLeadSearchService $osm)
    {
        $data = $request->validate([
            'city' => ['required', 'string', 'max:120'],
            'refresh' => ['nullable', 'boolean'],
        ]);

        $result = $osm->discoverEmailLeads($data['city'], 25000, $request->boolean('refresh'));
        if ($result['error']) {
            return response()->json(['ok' => false, 'error' => $result['error']], 502);
        }

        return response()->json([
            'ok' => true,
            'city' => $result['city'],
            'total' => $result['total'],
            'cached' => $result['cached'],
            'niches' => $result['niches'],
        ]);
    }

    public function importOsmNiches(Request $request, OsmLeadSearchService $osm)
    {
        $data = $request->validate([
            'city' => ['required', 'string', 'max:120'],
            'niches' => ['required', 'array', 'min:1'],
            'niches.*' => ['string', 'max:80'],
        ]);

        $result = $osm->importDiscovered($data['city'], $data['niches'], 25000);
        if ($result['error']) {
            return back()->with('error', $result['error']);
        }

        return back()->with(
            'success',
            "Imported {$result['saved']} new email lead(s) ({$result['checked']} checked across selected niche(s)). Verify 'No website listed - verify'."
        );
    }

    public function extractFromUrl(Request $request, WebPageFetcher $fetcher, AiRouter $router)
    {
        $url = $request->validate(['url' => ['required', 'url', 'max:1000']])['url'];

        try {
            $text = $fetcher->fetchText($url);
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not fetch URL: '.$e->getMessage());
        }

        $extraction = $router->extractJson([
            [
                'role' => 'system',
                'content' => 'Extract business lead details from the webpage text. Return ONLY JSON with keys: business_name, niche, email, phone, facebook_url, city, address. Use null for unknown fields.',
            ],
            [
                'role' => 'user',
                'content' => "URL: {$url}\n\nPage text:\n{$text}",
            ],
        ]);

        if (! is_array($extraction['result']) || empty($extraction['result']['business_name'])) {
            return back()->with('error', $extraction['error'] ?? 'Could not extract a business lead from that URL.');
        }

        $data = $extraction['result'];
        $lowerUrl = strtolower($url);
        $isYelp = str_contains($lowerUrl, 'yelp.');
        $isFb = str_contains($lowerUrl, 'facebook.');

        $lead = Lead::create([
            'business_name' => trim((string) $data['business_name']),
            'niche' => $data['niche'] ?? null,
            'email' => filter_var($data['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null,
            'phone' => $data['phone'] ?? null,
            'yelp_url' => $isYelp ? $url : null,
            'facebook_url' => $isFb ? $url : (filter_var($data['facebook_url'] ?? null, FILTER_VALIDATE_URL) ?: null),
            'website' => (! $isYelp && ! $isFb) ? $url : null,
            'source' => 'pasted_link',
            'city' => $data['city'] ?? null,
            'address' => $data['address'] ?? null,
            'status' => 'new',
        ]);

        return redirect()->route('leads.show', $lead)->with('success', "Extracted lead: {$lead->business_name}");
    }
}
