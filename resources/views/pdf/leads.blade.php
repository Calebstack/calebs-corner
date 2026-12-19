<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px 32px; }
        body { font-family: DejaVu Sans, sans-serif; color: #17150f; font-size: 10.5px; }
        .brand { width: 100%; margin-bottom: 14px; border-bottom: 3px solid #ff5b3a; padding-bottom: 10px; }
        .mark { display: inline-block; width: 30px; height: 30px; line-height: 30px; text-align: center; background: #17150f; color: #fbf8f2; font-weight: bold; font-size: 13px; border-radius: 8px; }
        .mark b { color: #ff5b3a; }
        h1 { font-size: 19px; margin: 0; }
        p.sub { color: #7a7568; margin: 3px 0 0; font-size: 9.5px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border-bottom: 1px solid #e7e1d3; padding: 7px 8px; text-align: left; vertical-align: top; }
        th { background: #17150f; color: #fbf8f2; font-size: 9px; text-transform: uppercase; letter-spacing: 1px; }
        tr:nth-child(even) td { background: #fbf8f2; }
        .name { font-weight: bold; }
        .status { font-weight: bold; color: #c73a18; }
    </style>
</head>
<body>
    <table class="brand"><tr>
        <td style="border:0;padding:0;width:38px"><span class="mark">C<b>O</b></span></td>
        <td style="border:0;padding:0">
            <h1>Caleb's Corner &mdash; Leads Export</h1>
            <p class="sub">Generated {{ now()->format('M j, Y H:i') }} &middot; {{ $leads->count() }} lead(s)</p>
        </td>
    </tr></table>
    <table>
        <thead>
            <tr>
                <th>Business</th>
                <th>Niche / City</th>
                <th>Email</th>
                <th>Links</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($leads as $lead)
                <tr>
                    <td class="name">{{ $lead->business_name }}</td>
                    <td>{{ $lead->niche }} @if($lead->city)({{ $lead->city }})@endif</td>
                    <td>{{ $lead->email }}</td>
                    <td>
                        @if($lead->sourceUrl())Source: {{ $lead->sourceUrl() }}<br>@endif
                        @if($lead->facebook_url && $lead->facebook_url !== $lead->sourceUrl())FB: {{ $lead->facebook_url }}@endif
                    </td>
                    <td class="status">{{ ucfirst($lead->status) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
