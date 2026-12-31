@extends('layouts.site')

@php
    use App\Models\SiteSetting as S;
    use App\Support\Site;
    use App\Support\Stripe;
    $email = S::get('contact_email');
    $phone = S::get('contact_phone');
@endphp

@section('title', S::get('fees_meta_title'))
@section('description', S::get('fees_meta_description'))

@section('content')
<header class="page-head">
    <div class="wrap">
        <h1>{{ S::get('fees_h1') }}</h1>
        <p class="page-lead">{{ S::get('fees_intro') }}@if(Site::bookingLinks()) {{ S::get('fees_intro_booking') }}@endif</p>
    </div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>

<div class="section">
    <div class="wrap">
        <section class="split row row-first" aria-labelledby="payment">
            <h2 id="payment">{{ S::get('fees_payment_title') }}</h2>
            <div class="prose"><p>{{ S::get('fees_payment') }}</p></div>
        </section>

        <section class="split row" aria-labelledby="cancel">
            <h2 id="cancel">{{ S::get('fees_cancel_title') }}</h2>
            <div class="prose"><p>{{ S::get('fees_cancel') }}</p></div>
        </section>

        @if(\App\Support\Imagery::exists('fees'))
            <div class="scene-row">@include('site.partials.photo', ['slot' => 'fees'])</div>
        @endif

        <section class="panel" id="book" aria-labelledby="book-title">
            <div class="split">
            <h2 id="book-title">{{ S::get('fees_book_title') }}</h2>
            <div class="prose">
                @php $links = Site::bookingLinks(); @endphp
                @if($links)
                    @if(count($links) === 1)
                        @include('site.partials.book')
                    @else
                        <ul class="book-options">
                            @foreach($links as $link)
                                <li><a class="btn" href="{{ $link['url'] }}">{{ $link['label'] ?: 'Booking option '.$loop->iteration }} @include('site.partials.icon', ['name' => 'arrow'])</a></li>
                            @endforeach
                        </ul>
                    @endif
                @else
                    <p>Online booking is not open yet.@if($email || $phone) To arrange an appointment, please get in touch.@endif</p>
                    @if($email)
                        <p><a class="btn" href="mailto:{{ $email }}">Email to arrange a session</a></p>
                        <p>{{ \Illuminate\Support\Str::before($email, '@') }}<wbr>&#64;{{ \Illuminate\Support\Str::after($email, '@') }}</p>
                    @endif
                    @if($phone)<p><a class="text-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">Call {{ $phone }}</a></p>@endif
                @endif

                @if(request('payment') === 'received')
                    <p role="status"><strong>Thank you. Your payment was sent to Stripe.</strong></p>
                @elseif(request('payment') === 'unavailable')
                    <p role="alert">Online payment is not available just now. Please try again later or pay another way.</p>
                @endif

                @if(Stripe::enabled())
                    <h3>Pay online</h3>
                    <p>{{ Stripe::price() }}, paid on Stripe’s secure page. Paying online is optional.@if(Stripe::monthly()) You are charged every month until you cancel. To cancel, contact the practice.@endif</p>
                    <form method="post" action="{{ route('pay') }}">
                        <button class="btn" type="submit">Pay with Stripe</button>
                    </form>
                @endif
            </div>
            </div>
        </section>

        <p class="notice" role="note">{{ S::get('fees_emergency') }}</p>
    </div>
</div>
@endsection
