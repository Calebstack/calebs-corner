<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingAction extends Model
{
    protected $fillable = ['type', 'payload', 'status', 'conversation_id'];
    protected function casts(): array { return ['payload' => 'array']; }
}
