<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reminder extends Model
{
    protected $fillable = ['lead_id', 'due_at', 'type', 'status', 'draft_body'];
    protected function casts(): array { return ['due_at' => 'datetime']; }
}
