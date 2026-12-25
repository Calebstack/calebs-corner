<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    protected $fillable = [
        'business_name',
        'niche',
        'email',
        'phone',
        'website',
        'yelp_url',
        'facebook_url',
        'source',
        'osm_id',
        'address',
        'city',
        'status',
        'messaged_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'messaged_at' => 'datetime',
        ];
    }

    public function outreachLogs(): HasMany
    {
        return $this->hasMany(OutreachLog::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    /**
     * Direct URL to the original source record (OpenStreetMap element, Yelp, Facebook, or website).
     */
    public function sourceUrl(): ?string
    {
        if ($this->source === 'wikidata' && $this->osm_id) {
            return 'https://www.wikidata.org/wiki/'.urlencode(trim($this->osm_id));
        }

        if ($this->source === 'osm' && $this->osm_id) {
            $id = trim($this->osm_id);
            if (preg_match('/^(node|way|relation)\/\d+$/', $id)) {
                return "https://www.openstreetmap.org/{$id}";
            }
            if (ctype_digit($id)) {
                return "https://www.openstreetmap.org/node/{$id}";
            }
        }

        return $this->yelp_url ?: $this->facebook_url ?: $this->website ?: null;
    }

    /**
     * Quick Google Maps lookup URL to verify whether the business has a website or updated info.
     */
    public function mapsSearchUrl(): string
    {
        $query = trim(implode(' ', array_filter([$this->business_name, $this->address ?: $this->city])));

        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($query);
    }
}
