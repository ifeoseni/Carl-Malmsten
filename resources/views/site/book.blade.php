@extends('layouts.site')

@php
    use App\Models\SiteSetting as S;
    use App\Support\Booking;
    use App\Support\Site;
    use App\Support\Square;
    $outside = Site::outsideLinks();
    $embed = Site::calendarEmbed();
@endphp

@section('title', 'Book an appointment | '.S::get('brand_name'))
@section('description', 'Choose a session and a time that suits you.')
@section('noindex', '1')

@section('content')
<header class="page-head">
    <div class="wrap narrow"><h1>Book an appointment</h1></div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>
<div class="section">
    <div class="wrap narrow booking">
        @if($errors->any())<p class="notice" role="alert">{{ $errors->first() }}</p>@endif

        @if(Booking::enabled())
        <div id="booking-flow" aria-live="polite">
        <h2>1. Choose a session</h2>
        <ul class="choices">
            @forelse($services as $s)
                <li><a data-step href="{{ route('book', ['session' => $s->key()]) }}" @if($service?->is($s)) aria-current="true" @endif>
                    <strong>{{ $s->name }}</strong><span>{{ $s->minutes }} minutes @if($s->price_cents) · ${{ number_format($s->price_cents / 100, 2) }} CAD @endif</span></a></li>
            @empty
                <li>No sessions can be booked online yet. Please contact the practice.</li>
            @endforelse
        </ul>

        @if($service)
            <h2>2. Choose a day</h2>
            @if($unavailable)
                <p role="alert">Online booking is temporarily unavailable. Please try again later or contact the practice.</p>
            @elseif(! $slots)
                <p>There are no open times just now. Please contact the practice.</p>
            @else
                @include('site.partials.availability', ['to' => fn ($day) => route('book', ['session' => $service->key(), 'day' => $day])])

                <form method="post" action="{{ route('book.store') }}" class="fields">
                    @csrf
                    <input type="hidden" name="service" value="{{ $service->key() }}">
                    <fieldset class="times">
                        <legend id="times">3. Choose a time on {{ \Carbon\Carbon::parse($date)->format('l, F j') }} ({{ Booking::zoneLabel($slots[$date][0]) }})</legend>
                        @php $fee = $service->offer(Booking::tiers()[0], $slots[$date][0]->dayOfWeek)['price_cents']; @endphp
                        @if($fee)<p class="fee">Fee for this day: <strong>${{ number_format($fee / 100, 2) }} CAD</strong></p>@endif
                        @foreach($slots[$date] as $time)
                            <label><input type="radio" name="start" value="{{ $time->toIso8601String() }}" @checked(old('start') === $time->toIso8601String()) required> {{ $time->format('g:i a') }}</label>
                        @endforeach
                    </fieldset>
                    <h2>4. Your details</h2>
                    <label for="name">Full name</label>
                    <input id="name" name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" required maxlength="200" autocomplete="email" value="{{ old('email') }}">
                    <label for="phone">Phone (optional)</label>
                    <input id="phone" type="tel" name="phone" maxlength="40" autocomplete="tel" value="{{ old('phone') }}">
                    @if(\App\Support\Sms::enabled())
                        <label class="agree"><input type="checkbox" name="sms_ok" value="1" @checked(old('sms_ok'))>
                            <span>Also text me a reminder at this phone number. Message rates may apply.</span></label>
                    @endif
                    <div class="trap" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
                    <fieldset class="times pay-choice">
                        <legend>5. How would you like to pay?</legend>
                        @if($service->payment_link || $service->links || Square::connected())<label><input type="radio" name="pay_with" value="square" @checked(old('pay_with') === 'square')> Online with Square</label>@endif
                        <label><input type="radio" name="pay_with" value="etransfer" @checked(old('pay_with') === 'etransfer')> E-transfer</label>
                        <label><input type="radio" name="pay_with" value="cash" @checked(old('pay_with') === 'cash')> Cash</label>
                    </fieldset>
                    <label class="agree"><input type="checkbox" name="consent" value="1" required>
                        <span>I agree that these details are kept to manage my appointment, as described in the <a href="{{ route('privacy') }}">privacy policy</a>.</span></label>
                    @if($cancel = trim((string) S::get('fees_cancel')))<p class="hint"><strong>{{ S::get('fees_cancel_title') }}:</strong> {{ $cancel }}</p>@endif
                    <p class="hint">No payment is needed to book. If you choose Square, the pay button appears once your booking is confirmed. Please do not include health information.</p>
                    <button class="btn" type="submit">Confirm booking</button>
                </form>
            @endif
        @endif
        </div>
        @endif

        @if($outside)
            <h2>{{ Booking::enabled() ? 'Or book through Google Calendar' : 'Choose your time' }}</h2>
            @if($embed)
                <p>Google Calendar shows the available days and times below.</p>
                <div class="calendar-embed"><iframe src="{{ $embed }}" title="Google appointment booking" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
                <p><a class="text-link" href="{{ str_replace('?gv=true', '', $embed) }}" rel="noreferrer">Calendar not showing? Open it in Google</a></p>
            @else
                <p>This opens our scheduling provider’s secure page.</p>
                <p>@foreach($outside as $link)<a class="btn btn-forest" href="{{ $link['url'] }}" rel="noreferrer">{{ $link['label'] && $link['label'] !== 'Book online' ? $link['label'] : (str_contains($link['url'], 'google') ? 'Book with Google Calendar' : 'Book on our provider’s page') }}</a> @endforeach</p>
            @endif
        @endif

        @unless(Booking::enabled())
            <h2>Ways to pay</h2>
            <ul class="choices">
                @foreach($services->filter->payment_link as $s)
                    <li><a href="{{ $s->payment_link }}" rel="noreferrer"><strong>{{ $s->name }}: pay with Square</strong><span>@if($s->price_cents)${{ number_format($s->price_cents / 100, 2) }} CAD @endif</span></a></li>
                @endforeach
            </ul>
            <p>@if($services->filter->payment_link->isEmpty())<strong>Square:</strong> a secure payment link can be provided for your session.<br>@endif
                <strong>E-transfer:</strong> {{ S::get('etransfer_note') ?: 'ask the practice for the details.' }}<br>
                <strong>Cash:</strong> paid at your session.</p>
            <p>Paying online is optional.</p>
        @endunless
    </div>
</div>
@endsection
