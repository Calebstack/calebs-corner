<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobListing extends Model
{
    protected $fillable = ['title', 'company', 'url', 'source', 'location', 'status', 'applied_at', 'notes'];
    protected function casts(): array { return ['applied_at' => 'datetime']; }
    public function outreachLogs(): HasMany { return $this->hasMany(OutreachLog::class); }
}
