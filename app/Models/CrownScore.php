<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrownScore extends Model
{
    protected $fillable = [
        'username',
        'score',
    ];

    protected $casts = [
        'score' => 'integer',
    ];
}
