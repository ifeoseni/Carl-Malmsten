<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutsideBooking extends Model
{
    protected $guarded = [];

    // A Google title can carry a client's name, so it is encrypted like other client details.
    protected $casts = ['title' => 'encrypted', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
}
