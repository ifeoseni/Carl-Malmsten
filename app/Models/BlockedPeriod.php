<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockedPeriod extends Model
{
    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
}
