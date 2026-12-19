<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 11px; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        p.sub { color: #64708a; margin-top: 0; margin-bottom: 14px; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d7dce5; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #eef1f8; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Caleb's Corner — Leads Export</h1>
    <p class="sub">Generated {{ now()->format('M j, Y H:i') }} · {{ $leads->count() }} lead(s)</p>
    <table>
        <thead>
            <tr>
                <th>Business</th>
                <th>Niche / City</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Links</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($leads as $lead)
                <tr>
                    <td>{{ $lead->business_name }}</td>
                    <td>{{ $lead->niche }} @if($lead->city)({{ $lead->city }})@endif</td>
                    <td>{{ $lead->phone }}</td>
                    <td>{{ $lead->email }}</td>
                    <td>
                        @if($lead->website)Web: {{ $lead->website }}<br>@endif
                        @if($lead->yelp_url)Yelp: {{ $lead->yelp_url }}<br>@endif
                        @if($lead->facebook_url)FB: {{ $lead->facebook_url }}@endif
                    </td>
                    <td>{{ ucfirst($lead->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
