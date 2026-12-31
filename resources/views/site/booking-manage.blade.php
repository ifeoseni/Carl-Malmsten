@extends('layouts.site')

@php
    use App\Models\SiteSetting as S;
    use App\Support\Booking;
    use App\Support\Square;
    $a = $appointment;
    $keys = [$a->reference, $a->token];
    $cancelled = $a->status === 'cancelled';
    $past = $a->ends_at->isPast();
    $heading = $cancelled ? 'Appointment cancelled' : ($past ? 'Your past appointment' : 'You are booked');
@endphp

@section('title', 'Your appointment | '.S::get('brand_name'))
@section('noindex', '1')

@section('content')
<header class="page-head">
    <div class="wrap narrow"><h1>{{ $heading }}</h1></div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>
<div class="section">
    <div class="wrap narrow booking">
        @if(session('status'))<p class="flash" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<p class="flash flash-error" role="alert">{{ $errors->first() }}</p>@endif

        <section class="card" aria-label="Appointment details">
            <p class="badges"><span class="badge {{ $cancelled ? 'badge-off' : 'badge-on' }}">{{ $cancelled ? 'Cancelled' : ($past ? 'Past' : 'Confirmed') }}</span>
                <span class="badge {{ $a->payment_status === 'paid' ? 'badge-on' : '' }}">{{ ucfirst(str_replace('_', ' ', $a->payment_status)) }}</span></p>
            <p class="when">{{ $a->localStart()->format('l, F j, Y') }}<br>{{ $a->localStart()->format('g:i a') }} <small>({{ Booking::zoneLabel($a->localStart()) }})</small></p>
            <dl>
                <div><dt>Session</dt><dd>{{ $a->service_name }}, {{ $a->minutes }} minutes</dd></div>
                @if($a->price_cents)<div><dt>Fee</dt><dd>${{ number_format($a->price_cents / 100, 2) }} CAD</dd></div>@endif
                @if($a->paid_cents)<div><dt>Received</dt><dd>${{ number_format($a->paid_cents / 100, 2) }} CAD</dd></div>@endif
                @if($a->payment_status === 'part_paid')<div><dt>Still to pay</dt><dd>${{ number_format(($a->price_cents - $a->paid_cents) / 100, 2) }} CAD</dd></div>@endif
                <div><dt>Reference</dt><dd>{{ $a->reference }}</dd></div>
            </dl>
            @if(! $cancelled && ! $past)<p><a class="text-link" href="{{ route('book.calendar', $keys) }}">Add to my calendar</a></p>@endif
            @if($a->receipt_url)<p><a class="text-link" href="{{ $a->receipt_url }}" rel="noreferrer">View your Square receipt</a></p>@endif
        </section>

        @if($a->status === 'booked' && in_array($a->payment_status, ['unpaid', 'part_paid']))
            <section class="card">
                <h2>Payment</h2>
                @if($a->pay_with === 'cash')<p>You chose to pay cash at your session.@if(Square::canPay($a)) If you prefer, you can pay online now instead.@endif</p>
                @elseif($a->pay_with === 'etransfer')<p>You chose e-transfer. {{ S::get('etransfer_note') ?: 'The practice will give you the details.' }}<br>Put <strong>{{ $a->reference }}</strong> in the message.</p>
                @else<p>Paying online is optional. Cash and e-transfer are also accepted. {{ S::get('etransfer_note') }}</p>@endif
                @if(Square::canPay($a))
                    <form method="post" action="{{ route('book.pay', $keys) }}">@csrf<button class="btn" type="submit">Pay online with Square</button></form>
                @endif
            </section>
        @endif

        @if($canChange)
            @if($slots)
                <details class="card" @if(request()->has('day')) open @endif>
                    <summary>Move to another time</summary>
                    <div id="booking-flow" aria-live="polite">
                        @include('site.partials.availability', ['to' => fn ($day) => route('book.manage', [...$keys, 'day' => $day])])
                        <form method="post" action="{{ route('book.reschedule', $keys) }}" class="fields">
                            @csrf
                            <fieldset class="times">
                                <legend id="times">{{ \Carbon\Carbon::parse($date)->format('l, F j') }}</legend>
                                @php $newFee = $a->payment_status === 'unpaid' ? \App\Models\BookingService::find($a->booking_service_id)?->offer($a->tier ?? Booking::tiers()[0], $slots[$date][0]->dayOfWeek)['price_cents'] : null; @endphp
                                @if($newFee && $newFee !== $a->price_cents)<p class="fee">On this day the fee becomes <strong>${{ number_format($newFee / 100, 2) }} CAD</strong>.</p>@endif
                                @foreach($slots[$date] as $time)
                                    <label><input type="radio" name="start" value="{{ $time->toIso8601String() }}" required> {{ $time->format('g:i a') }}</label>
                                @endforeach
                            </fieldset>
                            <button class="btn" type="submit">Move appointment</button>
                        </form>
                    </div>
                </details>
            @endif
            <details class="card">
                <summary>Cancel appointment</summary>
                <p>This frees your time for someone else and cannot be undone.</p>
                @if(S::get('fees_cancel'))<p class="hint">{{ S::get('fees_cancel') }}</p>@endif
                <form method="post" action="{{ route('book.cancel', $keys) }}">@csrf<button class="btn btn-forest" type="submit">Yes, cancel my appointment</button></form>
            </details>
        @elseif($a->status === 'booked' && ! $past)
            <p class="card">This appointment can no longer be changed online. Please contact the practice.</p>
        @endif

        @if($cancelled)<p><a class="btn" href="{{ route('book') }}">Book another time</a></p>@endif
    </div>
</div>
@endsection
