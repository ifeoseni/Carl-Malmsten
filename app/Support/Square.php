<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\AppointmentPayment;
use App\Models\SiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

/**
 * Square's hosted checkout. Cards are typed on Square's page only, and Square sends the
 * receipt. Without an access token, each service's ordinary Square payment link is used.
 */
class Square
{
    public static function connected(): bool
    {
        return (bool) Secrets::get('square_token') && (bool) SiteSetting::get('square_location');
    }

    /** Where this appointment can be paid online, or null when there is no way to. */
    public static function canPay(Appointment $a): bool
    {
        if ($a->status !== 'booked') {
            return false;
        }

        // The owner's own link charges the whole fee, so it is not offered for a remainder.
        return match ($a->payment_status) {
            'unpaid' => (static::connected() && $a->price_cents) || $a->payment_link,
            'part_paid' => static::connected() && Payments::balance($a) > 0,
            default => false,
        };
    }

    /** The owner's own payment link when there is one, otherwise a checkout made for this appointment. */
    public static function checkoutUrl(Appointment $a): ?string
    {
        $link = $a->payment_status === 'part_paid' ? null : $a->payment_link;

        if ($link || ! static::connected() || ! $a->price_cents || ! ($due = Payments::balance($a))) {
            return $link;
        }

        $host = static::host();
        $body = [
            'idempotency_key' => $a->reference.'-'.$a->price_cents.'-'.$due,
            'order' => [
                'location_id' => SiteSetting::get('square_location'),
                'reference_id' => $a->reference,
                'line_items' => [['name' => $a->service_name, 'quantity' => '1', 'base_price_money' => ['amount' => $due, 'currency' => 'CAD']]],
            ],
            'checkout_options' => ['redirect_url' => $a->manageUrl()],
        ];
        $send = fn (array $body) => Http::withToken(Secrets::get('square_token'))->timeout(15)->post($host.'/v2/online-checkout/payment-links', $body);
        $response = $send($body + array_filter(['pre_populated_data' => array_filter(['buyer_email' => $a->email])]));

        // Square refuses some addresses outright. The email is only a convenience, so ask again without it.
        if ($response->status() === 400 && $response->json('errors.0.field') === 'pre_populated_data.buyer_email') {
            $response = $send(array_merge($body, ['idempotency_key' => $body['idempotency_key'].'-plain']));
        }
        $url = (string) $response->json('payment_link.url');

        if ($response->failed() || ! str_starts_with($url, 'https://')) {
            logger()->warning('Square checkout failed', ['status' => $response->status()]);

            return $a->payment_link;
        }

        $order = $response->json('payment_link.order_id');

        // A fee change makes a new checkout, but the client may still pay on the old page.
        if ($a->square_order_id && $a->square_order_id !== $order) {
            $a->earlier_square_orders = trim($a->earlier_square_orders.' '.$a->square_order_id);
        }
        $a->fill(['square_order_id' => $order])->save();

        return $url;
    }

    private static function host(): string
    {
        return SiteSetting::get('square_env') === 'sandbox' ? 'https://connect.squareupsandbox.com' : 'https://connect.squareup.com';
    }

    /**
     * Reads the last week's payments from the owner's account, so that bookings are marked even
     * when a notice from Square was missed or never set up.
     */
    public static function sync(): void
    {
        if (! static::connected() || ! Appointment::whereIn('payment_status', ['unpaid', 'part_paid', 'paid'])->where('starts_at', '>', now()->subMonth())->exists()) {
            return;
        }

        $query = ['begin_time' => now()->subWeek()->toIso8601String(), 'location_id' => SiteSetting::get('square_location'), 'sort_order' => 'ASC', 'limit' => 100];

        for ($page = 0; $page < 10; $page++) {
            $response = Http::withToken(Secrets::get('square_token'))->timeout(15)->get(static::host().'/v2/payments', $query);

            if ($response->failed()) {
                logger()->warning('Square payments could not be read', ['status' => $response->status()]);

                return;
            }

            foreach ($response->json('payments', []) as $payment) {
                static::apply(['data' => ['object' => ['payment' => $payment]]]);
            }

            if (! ($query['cursor'] = $response->json('cursor'))) {
                return;
            }
        }
    }

    /**
     * The appointment a payment belongs to. A checkout made here carries its order number. A payment
     * through the owner's own link does not, so it is matched on the client's email and the exact fee,
     * and to the soonest session when several fit.
     */
    private static function appointmentFor(array $payment): ?Appointment
    {
        $byOrder = Appointment::whereNotNull('square_order_id')->where('square_order_id', $payment['order_id'] ?? '')->first()
            ?? (empty($payment['order_id']) ? null : Appointment::where('earlier_square_orders', 'like', '%'.$payment['order_id'].'%')->first())
            ?? static::known($payment['id'] ?? '');

        $email = strtolower($payment['buyer_email_address'] ?? '');
        $amount = $payment['amount_money']['amount'] ?? null;

        if ($byOrder || $email === '' || ! $amount) {
            return $byOrder;
        }

        // The owner was already asked to record this one by hand.
        if (in_array($payment['id'] ?? '', explode(' ', (string) SiteSetting::get('square_unmatched')), true)) {
            return null;
        }

        $paidAt = CarbonImmutable::parse($payment['created_at'] ?? 'now');

        // Recorded by hand before Square was read: the number joins that line instead of paying twice.
        $ids = Appointment::where('email_hash', Appointment::emailHash($email))->pluck('id');
        $byHand = AppointmentPayment::whereIn('appointment_id', $ids)->where('method', 'square')->whereNull('external_id')
            ->whereNull('voided_at')->where('amount_cents', $amount)->where('paid_at', '>=', $paidAt->subMinutes(5)->utc())->orderBy('id')->first();

        if ($byHand && ! empty($payment['id'])) {
            $byHand->update(['external_id' => $payment['id']]);

            return Appointment::find($byHand->appointment_id);
        }

        $theirs = Appointment::where('payment_status', 'unpaid')->whereIn('status', ['booked', 'completed'])->whereNotNull('payment_link')->get()
            ->filter(fn ($a) => strtolower((string) $a->email) === $email && $a->created_at->lte($paidAt->addMinutes(5)));

        // Weekly sessions at one fee look alike, so the payment goes to the soonest one. A different
        // amount is still taken when only one session could be meant: what Square received is what counts.
        $match = $theirs->where('price_cents', $amount)->sortBy('starts_at')->first() ?? ($theirs->count() === 1 ? $theirs->first() : null);

        if (! $match && $theirs->isNotEmpty()) {
            static::unmatched($payment['id'] ?? '', $amount);
        }

        return $match;
    }

    /** The appointment an already recorded payment belongs to. */
    private static function known(string $paymentId): ?Appointment
    {
        $id = $paymentId === '' ? null : AppointmentPayment::where('external_id', $paymentId)->value('appointment_id');

        return $id ? Appointment::find($id) : null;
    }

    /** Money that could belong to more than one booking: the owner is told once and decides. */
    private static function unmatched(string $paymentId, int $cents): void
    {
        $told = explode(' ', (string) SiteSetting::get('square_unmatched'));

        if ($paymentId === '' || in_array($paymentId, $told, true) || ! ($to = Booking::ownerEmail())) {
            return;
        }

        SiteSetting::set('square_unmatched', trim(implode(' ', array_slice([...$told, $paymentId], -50))), 'booking');
        Booking::notify($to, 'A Square payment needs matching', 'Square received $'.number_format($cents / 100, 2)
            .' CAD from a client who has more than one unpaid booking, and the amount fits none of them. Open the payment in Square, then record it on the right appointment.'
            ."\n\n".route('admin.appointments'));
    }

    /**
     * Appointments made in Square Appointments. No client details are read. A square_env of
     * "sandbox" reads the test account.
     *
     * @return list<array{id: string, title: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable}>
     */
    public static function bookings(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $found = [];

        // Square accepts at most 31 days at a time.
        for ($start = $from; $start < $to; $start = $start->addDays(30)) {
            $query = ['location_id' => SiteSetting::get('square_location'), 'limit' => 100,
                'start_at_min' => $start->utc()->toIso8601ZuluString(), 'start_at_max' => $start->addDays(30)->min($to)->utc()->toIso8601ZuluString()];

            do {
                $response = Http::withToken(Secrets::get('square_token'))->timeout(15)->get(static::host().'/v2/bookings', $query);

                // An account that only takes payments has no appointments to read.
                if (str_contains((string) $response->json('errors.0.detail'), 'not onboarded to Appointments')) {
                    return [];
                }
                $response->throw();

                foreach ($response->json('bookings', []) as $b) {
                    if (in_array($b['status'] ?? '', ['PENDING', 'ACCEPTED'], true)) {
                        $begins = CarbonImmutable::parse($b['start_at']);
                        $minutes = array_sum(array_column($b['appointment_segments'] ?? [], 'duration_minutes')) ?: 60;
                        $found[$b['id']] = ['id' => $b['id'], 'title' => 'Square appointment', 'starts_at' => $begins, 'ends_at' => $begins->addMinutes($minutes)];
                    }
                }
            } while ($query['cursor'] = $response->json('cursor'));
        }

        return array_values($found);
    }

    /** @return list<array{id: string, status?: string, currency?: string}> */
    public static function locations(): array
    {
        return Http::withToken(Secrets::get('square_token'))->timeout(15)->get(static::host().'/v2/locations')->throw()->json('locations', []);
    }

    public static function webhookUrl(): string
    {
        return route('square.webhook');
    }

    public static function signed(string $body, ?string $signature): bool
    {
        $key = Secrets::get('square_webhook_key');

        return $key && $signature
            && hash_equals(base64_encode(hash_hmac('sha256', static::webhookUrl().$body, $key, true)), $signature);
    }

    /** Applies a payment or refund notice from Square to its appointment. */
    public static function apply(array $event): void
    {
        $payment = $event['data']['object']['payment'] ?? null;

        if ($payment && static::isOurs($payment) && ($a = static::appointmentFor($payment))) {
            $cents = (int) ($payment['amount_money']['amount'] ?? 0);

            if (Payments::record($a, 'square', $cents, $payment['id'], $payment['receipt_url'] ?? null, (int) ($payment['refunded_money']['amount'] ?? 0))) {
                $money = fn (int $c) => '$'.number_format($c / 100, 2);
                Booking::tellOwner($a, match (true) {
                    $a->status === 'cancelled' => 'Payment for a cancelled appointment: may need refunding',
                    $a->payment_status === 'part_paid' => 'Part payment: '.$money($a->paid_cents).' of '.$money($a->price_cents),
                    $a->price_cents && $a->paid_cents > $a->price_cents => 'Paid more than the fee: '.$money($a->paid_cents).' for '.$money($a->price_cents),
                    default => 'Payment received',
                });
            }
        }

        if (($refund = $event['data']['object']['refund'] ?? null) && ($refund['status'] ?? '') === 'COMPLETED') {
            Payments::refunded((string) ($refund['payment_id'] ?? ''), (int) ($refund['amount_money']['amount'] ?? 0));
        }
    }

    /** Completed, in Canadian dollars, and taken at the practice's own location. */
    private static function isOurs(array $payment): bool
    {
        return ($payment['status'] ?? '') === 'COMPLETED' && ! empty($payment['id']) && ($payment['amount_money']['amount'] ?? 0) > 0
            && ($payment['amount_money']['currency'] ?? 'CAD') === 'CAD'
            && (! isset($payment['location_id']) || $payment['location_id'] === SiteSetting::get('square_location'));
    }
}
