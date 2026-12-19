<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OutreachLog extends Model
{
    protected $table = 'outreach_logs';

    protected $fillable = [
        'lead_id',
        'job_listing_id',
        'connected_email_id',
        'direction',
        'subject',
        'body',
        'sent_at',
        'gmail_message_id',
        'thread_id',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function jobListing(): BelongsTo
    {
        return $this->belongsTo(JobListing::class);
    }

    public function connectedEmail(): BelongsTo
    {
        return $this->belongsTo(ConnectedEmail::class);
    }
}
