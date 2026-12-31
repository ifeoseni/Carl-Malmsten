<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\Stripe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function show()
    {
        abort_unless(config('payments.stripe'), 404);

        return view('admin.payments');
    }

    public function update(Request $request)
    {
        abort_unless(config('payments.stripe'), 404);

        $data = $request->validate([
            'current_password' => 'required|current_password',
            'secret' => ['nullable', 'string', 'max:255', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9]+$/'],
            'remove_secret' => 'nullable|boolean',
            'enabled' => 'nullable|boolean',
            'billing' => 'required|in:once,monthly',
            'amount' => 'nullable|numeric|min:1|max:10000',
            'item' => 'nullable|string|max:80',
        ], ['secret.regex' => 'That is not a Stripe secret or restricted key. It starts with sk_ or rk_.']);

        $enabled = $request->boolean('enabled') && ! $request->boolean('remove_secret');
        $amount = (int) round(((float) ($data['amount'] ?? 0)) * 100);

        if ($enabled && ! ($data['secret'] ?? null) && ! Stripe::secret()) {
            throw ValidationException::withMessages(['secret' => 'Enter your Stripe key before turning payments on.']);
        }

        if ($enabled && $amount < 100) {
            throw ValidationException::withMessages(['amount' => 'Enter the amount to charge before turning payments on.']);
        }

        // People paying every month need a way to ask to stop.
        if ($enabled && $data['billing'] === 'monthly' && ! SiteSetting::get('contact_email') && ! SiteSetting::get('contact_phone')) {
            throw ValidationException::withMessages(['billing' => 'Add a contact email or phone (Customize Page) before charging monthly, so clients can ask to cancel.']);
        }

        if ($request->boolean('remove_secret')) {
            SiteSetting::set(Stripe::SECRET, null, 'payments');
        } elseif (! empty($data['secret'])) {
            SiteSetting::set(Stripe::SECRET, Crypt::encryptString($data['secret']), 'payments');
        }

        foreach ([
            'stripe_enabled' => $enabled ? '1' : '0',
            'stripe_billing' => $data['billing'],
            'stripe_amount' => (string) $amount,
            'stripe_item' => $data['item'] ?? '',
        ] as $key => $value) {
            SiteSetting::set($key, $value, 'payments');
        }

        return redirect()->route('admin.payments')->with('success', 'Payment settings saved.');
    }
}
