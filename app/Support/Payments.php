<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentPayment;
use Illuminate\Support\Facades\DB;

/**
 * The record of money received. Every change runs in one transaction with the appointment's row
 * locked, so a notice from Square, the five-minute reading and the owner cannot overwrite each
 * other. The appointment's own payment fields are only ever worked out from these lines.
 */
class Payments
{
    /**
     * Adds a payment, or brings a known Square payment up to date.
     *
     * @return bool true when this is money not seen before
     */
    public static function record(Appointment $appointment, string $method, int $cents, ?string $externalId = null, ?string $receipt = null, int $refunded = 0): bool
    {
        return static::locked($appointment, function (Appointment $a) use ($method, $cents, $externalId, $receipt, $refunded) {
            $line = $externalId ? AppointmentPayment::where('external_id', $externalId)->lockForUpdate()->first() : null;

            // The owner removed this one; reading it again must not bring it back.
            if ($line?->voided_at) {
                return false;
            }

            $new = ! $line;
            $line ??= new AppointmentPayment(['appointment_id' => $a->id, 'method' => $method, 'external_id' => $externalId, 'paid_at' => now()]);
            $line->amount_cents = $cents;
            // Notices can arrive out of order, so money returned never goes back down.
            $line->refunded_cents = min($cents, max((int) $line->refunded_cents, $refunded));
            $line->receipt_url = $receipt ?: $line->receipt_url;
            $line->save();

            return $new;
        });
    }

    public static function refunded(string $externalId, int $cents): void
    {
        $line = AppointmentPayment::where('external_id', $externalId)->first();

        if ($line && ($a = Appointment::find($line->appointment_id))) {
            static::record($a, $line->method, $line->amount_cents, $externalId, null, $cents);
        }
    }

    public static function refundAll(Appointment $appointment): void
    {
        static::locked($appointment, fn (Appointment $a) => AppointmentPayment::where('appointment_id', $a->id)->whereNull('voided_at')
            ->update(['refunded_cents' => DB::raw('amount_cents')]));
    }

    /** For a refund recorded by mistake. A refund Square really made is read back again. */
    public static function unrefundAll(Appointment $appointment): void
    {
        static::locked($appointment, fn (Appointment $a) => AppointmentPayment::where('appointment_id', $a->id)->whereNull('voided_at')
            ->update(['refunded_cents' => 0]));
    }

    public static function voidAll(Appointment $appointment): void
    {
        static::locked($appointment, fn (Appointment $a) => AppointmentPayment::where('appointment_id', $a->id)->whereNull('voided_at')
            ->update(['voided_at' => now()]));
    }

    /** What is still owed towards the fee, in cents. */
    public static function balance(Appointment $a): int
    {
        $received = (int) AppointmentPayment::where('appointment_id', $a->id)->whereNull('voided_at')->sum('amount_cents');

        return max(0, (int) $a->price_cents - $received);
    }

    private static function locked(Appointment $appointment, callable $change): mixed
    {
        return DB::transaction(function () use ($appointment, $change) {
            $a = Appointment::whereKey($appointment->getKey())->lockForUpdate()->firstOrFail();
            $result = $change($a);
            static::settle($a);
            $appointment->setRawAttributes($a->getAttributes(), true);

            return $result;
        }, 3);
    }

    private static function settle(Appointment $a): void
    {
        $lines = AppointmentPayment::where('appointment_id', $a->id)->whereNull('voided_at')->orderBy('id')->get();
        $gross = $lines->sum('amount_cents');
        $net = $gross - $lines->sum('refunded_cents');
        $last = $lines->last();
        $square = $lines->where('method', 'square')->last();

        $a->update([
            'payment_status' => match (true) {
                ! $last => 'unpaid',
                $net <= 0 => 'refunded',
                // Part of a fee kept or returned later does not reopen it; receiving too little does.
                $gross < (int) $a->price_cents => 'part_paid',
                default => 'paid',
            },
            'payment_method' => $last?->method, 'paid_cents' => $last ? $net : null, 'paid_at' => $lines->first()?->paid_at,
            'square_payment_id' => $square?->external_id, 'receipt_url' => $square?->receipt_url,
        ]);
    }
}
