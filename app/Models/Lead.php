<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $fillable = ['business_name', 'niche', 'email', 'phone', 'website', 'yelp_url', 'facebook_url', 'source', 'osm_id', 'address', 'city', 'status', 'messaged_at', 'notes'];
    protected function casts(): array { return ['messaged_at' => 'datetime']; }
    public function outreachLogs(): HasMany { return $this->hasMany(OutreachLog::class); }
    public function reminders(): HasMany { return $this->hasMany(Reminder::class); }
}
