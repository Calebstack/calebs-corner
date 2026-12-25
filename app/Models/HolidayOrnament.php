<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HolidayOrnament extends Model
{
    protected $fillable = [
        'icon',
        'x',
        'y',
        'author',
    ];

    protected $casts = [
        'x' => 'float',
        'y' => 'float',
    ];
}
