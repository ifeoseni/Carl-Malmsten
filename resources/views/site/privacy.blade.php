@extends('layouts.site')

@php use App\Models\SiteSetting as S; @endphp

@section('title', S::get('privacy_meta_title'))
@section('description', S::get('privacy_meta_description'))

@section('content')
<header class="page-head">
    <div class="wrap narrow"><h1>Privacy policy</h1></div>
    @include('site.partials.art', ['name' => 'ridges'])
</header>
<div class="section">
    <div class="wrap narrow prose">
        @php
            $body = str_replace("\r\n", "\n", (string) S::get('privacy_body'));
            // With the website's own booking on, the draft's "no forms" and outside-provider wording would be untrue.
            if (\App\Support\Booking::enabled()) {
                $body = str_replace(
                    ['This website has no contact or intake forms', "## Booking\n\nAppointments are booked through a separate booking provider. Information you enter there is handled under that provider's privacy policy.\n\n"],
                    ['Apart from online booking (described below), this website has no contact or intake forms', ''], $body);
            }
        @endphp
        {!! \Illuminate\Support\Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
        @if(\App\Support\Booking::enabled())
            <h2>Online booking</h2>
            <p>When you book here we keep your name, email address, phone number if you give it, the session and time, and whether it has been paid. Appointments booked through Google Calendar or Square Appointments are copied here with their time and calendar title. We do not ask for health information. These details are used to manage your appointment, send confirmations and reminders, and keep payment records.</p>
            <p>Booking pages use a cookie needed to submit the form safely. If a calendar is connected, the appointment time and a reference number are sent to Google Calendar. If you pay online, Square handles your payment details and sends the receipt; this website never receives your card number. These providers may process information outside Canada.</p>
        @endif
        @if(\App\Support\Site::calendarEmbed())
            <h2>Google booking calendar</h2>
            <p>The booking page shows Google’s appointment calendar. Google receives information such as your IP address when the page loads it, may set cookies, and handles what you enter under its own privacy policy.</p>
        @endif
        @if(\App\Support\Booking::enabled() && \App\Support\Sms::enabled())
            <h2>Text reminders</h2>
            <p>If you ask for a text reminder, your phone number and the appointment time are sent to Twilio, which may process them outside Canada. Ask the practice to stop the texts at any time.</p>
        @endif
        @if(! \App\Support\Booking::enabled() && \App\Support\Site::outsideLinks())
            <h2>Booking page</h2>
            <p>The booking page sets a necessary session cookie. It is not used for advertising or tracking.</p>
        @endif
        @if(\App\Models\Page::anyYouTube())
            <h2>Videos</h2>
            <p>Some pages include YouTube videos. Nothing is loaded from YouTube until you press play. After that, YouTube (Google) receives information such as your IP address, may set cookies or similar storage, and handles it under its own privacy policy.</p>
        @endif
        @if(\App\Support\Stripe::enabled())
            <h2>Online payment</h2>
            <p>If you choose to pay online, you are taken to Stripe, which collects your payment details and handles them under its own privacy policy. Stripe may process and store information outside Canada. This website never receives or stores your card details.</p>
        @endif
    </div>
</div>
@endsection
