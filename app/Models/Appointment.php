<?php

namespace App\Models;

use App\Support\Booking;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $guarded = [];

    // Matches the database, so a just-created appointment is complete: its confirmation email
    // depends on these to include the manage and pay link.
    protected $attributes = ['status' => 'booked', 'payment_status' => 'unpaid'];

    protected $casts = [
        'name' => 'encrypted', 'email' => 'encrypted', 'phone' => 'encrypted',
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'paid_at' => 'datetime', 'reminded_at' => 'datetime', 'calendar_starts_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $a) {
            if ($a->isDirty('email')) {
                $a->email_hash = static::emailHash($a->email);
            }
        });
    }

    /** A keyed fingerprint that finds a client's bookings without decrypting them all. */
    public static function emailHash(?string $email): ?string
    {
        return $email ? hash_hmac('sha256', strtolower(trim($email)), (string) config('app.key')) : null;
    }

    /** The start time on the practice's clock. */
    public function localStart(): CarbonInterface
    {
        return $this->starts_at->copy()->setTimezone(Booking::timezone());
    }

    public function when(): string
    {
        return $this->localStart()->format('l, F j, Y \a\t g:i a').' ('.Booking::zoneLabel($this->localStart()).')';
    }

    public function manageUrl(): string
    {
        return route('book.manage', [$this->reference, $this->token]);
    }
}
