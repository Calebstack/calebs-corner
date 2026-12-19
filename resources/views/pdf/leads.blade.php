<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:sans-serif;color:#172033}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ccc;padding:8px;text-align:left}th{background:#eee}</style></head>
<body><h1>Caleb's Corner Leads</h1><table><thead><tr><th>Business</th><th>Niche</th><th>Phone</th><th>Email</th><th>Links</th><th>Status</th></tr></thead><tbody>
@foreach($leads as $lead)<tr><td>{{ $lead->business_name }}</td><td>{{ $lead->niche }}</td><td>{{ $lead->phone }}</td><td>{{ $lead->email }}</td><td>{{ $lead->yelp_url }} {{ $lead->facebook_url }}</td><td>{{ $lead->status }}</td></tr>@endforeach
</tbody></table></body></html>
