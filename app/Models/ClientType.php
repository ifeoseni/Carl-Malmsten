<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientType extends Model
{
    protected $guarded = [];

    protected static function booted(): void
    {
        static::saved(fn () => app()->forgetInstance('booking.tiers'));
        static::deleted(fn () => app()->forgetInstance('booking.tiers'));
    }
}
