<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Text reminders through the owner's own Twilio account. Off until an account SID, token and sending
 * number are saved, and only sent to clients who asked for them.
 */
class Sms
{
    // No practice name by default: a lock screen should not show that someone sees a counsellor.
    public const DEFAULT_TEXT = 'Reminder: you have an appointment on {when}.';

    public static function enabled(): bool
    {
        return SiteSetting::get('sms_sid') && SiteSetting::get('sms_from') && Secrets::get('sms_token');
    }

    /** North American numbers may be typed any usual way; others need a leading "+". */
    public static function number(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with(trim((string) $phone), '+')) {
            return preg_match('/^\d{8,15}$/', $digits) ? '+'.$digits : null;
        }

        $digits = strlen($digits) === 10 ? '1'.$digits : $digits;

        return preg_match('/^1\d{10}$/', $digits) ? '+'.$digits : null;
    }

    public static function remind(Appointment $a): void
    {
        if ($a->sms_ok && ($to = static::number($a->phone))) {
            static::send($to, str_replace('{when}', $a->when(), SiteSetting::get('sms_text') ?: self::DEFAULT_TEXT));
        }
    }

    /** A failure is logged without the number, and not retried, so no one is texted twice. */
    public static function send(string $to, string $body): bool
    {
        if (! static::enabled()) {
            return false;
        }

        $sid = SiteSetting::get('sms_sid');

        try {
            $response = Http::withBasicAuth($sid, Secrets::get('sms_token'))->asForm()->timeout(15)
                ->post('https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($sid).'/Messages.json', [
                    'To' => $to, 'From' => SiteSetting::get('sms_from'), 'Body' => $body,
                ]);

            if ($response->failed()) {
                logger()->warning('Text message failed', ['status' => $response->status(), 'code' => $response->json('code')]);
            }

            return $response->successful();
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
