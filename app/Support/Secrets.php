<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** Keys and passwords: stored encrypted, never shown again, never in an export or backup. */
class Secrets
{
    public const KEYS = [Stripe::SECRET, 'google_key', 'square_token', 'square_webhook_key', 'sms_token', 'backup_password'];

    public static function get(string $key): ?string
    {
        $stored = SiteSetting::get($key);

        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }

    public static function set(string $key, ?string $value): void
    {
        SiteSetting::set($key, $value === null ? null : Crypt::encryptString($value), 'secrets');
    }
}
