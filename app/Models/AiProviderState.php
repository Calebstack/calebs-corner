<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiProviderState extends Model
{
    protected $primaryKey = 'provider';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $table = 'ai_provider_states';
    protected $fillable = ['provider', 'cooldown_until', 'last_error', 'last_used_at'];
    protected function casts(): array { return ['cooldown_until' => 'datetime', 'last_used_at' => 'datetime']; }
}
