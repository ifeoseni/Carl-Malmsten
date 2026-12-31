@extends('admin.layouts.admin')
@php
    use App\Models\SiteSetting as S;
    use App\Support\Stripe;
    $key = Stripe::secret();
    $amount = Stripe::amount() ? number_format(Stripe::amount() / 100, 2, '.', '') : '';
@endphp
@section('title', 'Payments')

@section('content')
    <h1 class="page">Payments</h1>

    @if($key && Stripe::testMode())
        <div class="notice error">This is a Stripe <strong>test</strong> key. No money moves, and the live website hides the pay button until you enter a live key.</div>
    @endif

    <form class="postbox" method="POST" action="{{ route('admin.payments.update') }}" autocomplete="off">
        @csrf @method('PUT')
        <div class="inside">
            <table class="form-table">
                <tr><th>Stripe payments</th><td>
                    <label><input type="checkbox" name="enabled" value="1" @checked(old('enabled', S::get('stripe_enabled') === '1'))> Show a “Pay online” button on Fees &amp; Booking</label>
                    <p class="desc">Off by default. Booking, cash and e-transfer work the same either way.</p>
                </td></tr>
                <tr><th><label for="secret">Secret key</label></th><td>
                    <input type="password" id="secret" name="secret" autocomplete="new-password" spellcheck="false">
                    <p class="desc">@if($key) A key ending in <code>{{ substr($key, -4) }}</code> is saved. Leave empty to keep it. @else From your Stripe Dashboard under Developers, API keys. A restricted key that can write Checkout Sessions is safest. @endif It is stored encrypted and never shown again.</p>
                    @if($key)<label><input type="checkbox" name="remove_secret" value="1"> Remove the saved key</label>@endif
                </td></tr>
                <tr><th><label for="billing">Charge</label></th><td>
                    <select id="billing" name="billing">
                        <option value="once" @selected(old('billing', S::get('stripe_billing')) !== 'monthly')>Once</option>
                        <option value="monthly" @selected(old('billing', S::get('stripe_billing')) === 'monthly')>Every month until cancelled</option>
                    </select>
                    <p class="desc">Monthly charges are stopped by you, in the Stripe Dashboard.</p>
                </td></tr>
                <tr><th><label for="amount">Amount (CAD)</label></th><td><input type="number" id="amount" name="amount" min="1" max="10000" step="0.01" value="{{ old('amount', $amount) }}"></td></tr>
                <tr><th><label for="item">Name on the payment page</label></th><td>
                    <input type="text" id="item" name="item" maxlength="80" value="{{ old('item', S::get('stripe_item')) }}" placeholder="Appointment">
                    <p class="desc">Keep it neutral: it appears on card statements and receipts. No health details.</p>
                </td></tr>
                <tr><th><label for="current_password">Your password</label></th><td><input type="password" id="current_password" name="current_password" required autocomplete="current-password"></td></tr>
            </table>
            <p style="margin-top:14px"><button class="button button-primary" type="submit">Save</button></p>
        </div>
    </form>
@endsection
