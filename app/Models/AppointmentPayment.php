<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppointmentPayment extends Model
{
    protected $guarded = [];

    protected $casts = ['paid_at' => 'datetime', 'voided_at' => 'datetime', 'amount_cents' => 'integer', 'refunded_cents' => 'integer'];
}
