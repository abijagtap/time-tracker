<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimeBreak extends Model
{
    public const CATEGORIES = ['Tea / Coffee', 'Lunch / Dinner', 'Walk', 'Personal', 'Rest', 'Other'];

    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime'];
}
