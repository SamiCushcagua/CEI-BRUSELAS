<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolTermActivity extends Model
{
    protected $fillable = [
        'section',
        'title',
        'event_date',
    ];

    protected $casts = [
        'event_date' => 'date',
    ];
}
