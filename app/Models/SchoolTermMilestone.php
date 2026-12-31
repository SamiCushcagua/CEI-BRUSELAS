<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolTermMilestone extends Model
{
    protected $fillable = [
        'slot',
        'title',
        'event_date',
    ];

    protected $casts = [
        'event_date' => 'date',
    ];
}
