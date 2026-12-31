<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Optional payment through Stripe's hosted Checkout page. Card details are typed on
 * Stripe's site only; this website stores no payment or client records.
 */
class Stripe
{
    public const SECRET = 'stripe_secret';

    public static function secret(): ?string
    {
        $stored = SiteSetting::get(self::SECRET);

        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null;
        }
    }

    public static function testMode(): bool
    {
        return str_contains((string) static::secret(), '_test_');
    }

    public static function monthly(): bool
    {
        return SiteSetting::get('stripe_billing') === 'monthly';
    }

    /** Price in cents. */
    public static function amount(): int
    {
        return (int) SiteSetting::get('stripe_amount');
    }

    public static function price(): string
    {
        return '$'.number_format(static::amount() / 100, 2).' CAD'.(static::monthly() ? ' per month' : '');
    }

    /** Whether visitors see the pay button. A test key never takes visitors' "payments" on the live site. */
    public static function enabled(): bool
    {
        return config('payments.stripe')
            && SiteSetting::get('stripe_enabled') === '1'
            && static::amount() >= 100
            && static::secret() !== null
            && ! (app()->isProduction() && static::testMode());
    }

    /** Creates a Checkout page and returns its address, or null if Stripe refuses. */
    public static function checkoutUrl(): ?string
    {
        $price = [
            'currency' => 'cad',
            'unit_amount' => static::amount(),
            'product_data' => ['name' => SiteSetting::get('stripe_item') ?: 'Appointment'],
        ];

        if (static::monthly()) {
            $price['recurring'] = ['interval' => 'month'];
        }

        $response = Http::asForm()->withToken(static::secret())->timeout(15)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => static::monthly() ? 'subscription' : 'payment',
                'line_items' => [['quantity' => 1, 'price_data' => $price]],
                'success_url' => route('fees').'?payment=received#book',
                'cancel_url' => route('fees').'#book',
            ]);

        $url = (string) $response->json('url');

        if ($response->failed() || ! str_starts_with($url, 'https://')) {
            // Stripe's message only: never the key or anything about the visitor.
            logger()->warning('Stripe checkout failed', ['status' => $response->status(), 'type' => $response->json('error.type')]);

            return null;
        }

        return $url;
    }
}
