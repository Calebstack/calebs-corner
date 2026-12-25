<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalebQuizAttempt extends Model
{
    protected $fillable = [
        'name',
        'snap_username',
        'device_token',
        'score',
        'is_winner',
        'duration_seconds',
    ];

    protected $casts = [
        'score' => 'integer',
        'is_winner' => 'boolean',
        'duration_seconds' => 'integer',
    ];
}
