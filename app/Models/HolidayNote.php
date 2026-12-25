<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HolidayNote extends Model
{
    protected $fillable = [
        'name',
        'stamp',
        'message',
        'page',
        'ip_hash',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];
}
