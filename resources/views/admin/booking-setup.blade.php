@extends('admin.layouts.admin')
@section('title', 'Booking Setup')

@php
    use App\Models\SiteSetting as S;
    use App\Support\Booking;
    use App\Support\Secrets;
    use App\Support\Square;
    $v = fn (string $key) => old($key, Booking::setting($key));
    $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    // After an error the form shows what was typed, not what is stored.
    $rows = old('services') ?? $services->mapWithKeys(fn ($s) => [$s->id => [
        'name' => $s->name, 'minutes' => $s->minutes, 'payment_link' => $s->payment_link, 'order' => $s->order, 'is_active' => $s->is_active,
        'price' => $s->price_cents !== null ? number_format($s->price_cents / 100, 2, '.', '') : '',
        'links' => array_map(fn ($l) => ['tier' => $l['tier'], 'days' => $l['days'], 'url' => $l['url'],
            'price' => $l['price_cents'] !== null ? number_format($l['price_cents'] / 100, 2, '.', '') : ''], $s->links ?? []),
    ]])->all() + ['new_1' => ['is_active' => true]];
@endphp

@section('head')
<style>
    .setup { max-width: 920px; }
    .setup input[type=time], .setup input[type=datetime-local] { padding: 7px 10px; border: 1px solid var(--field); border-radius: 4px; font: inherit; background: var(--surface); color: var(--text); }
    .setup input:not([type=checkbox]), .setup select { min-height: 40px; }
    .setup .field { display: block; font-weight: 600; min-width: 0; }
    .setup .field > input, .setup .field > select, .setup .field > textarea { display: block; width: 100%; margin-top: 4px; font-weight: 400; }
    .setup .field small { display: block; font-weight: 400; color: var(--muted); margin-top: 4px; }
    .setup .fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; align-items: end; }
    .setup .stack { display: grid; gap: 16px; }
    .session { border: 1px solid var(--border); border-radius: 8px; background: var(--surface-soft); padding: 16px; margin-bottom: 14px; display: grid; grid-template-columns: minmax(0, 3fr) repeat(3, minmax(0, 1fr)); gap: 14px; }
    .session .wide { grid-column: 1 / -1; }
    .session .checks { display: flex; flex-wrap: wrap; gap: 20px; }
    .links { display: grid; gap: 10px; }
    .link-row { border: 1px dashed var(--border); border-radius: 6px; background: var(--surface); padding: 12px; display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 12px; }
    .types td { padding: 6px 4px; }
    .types .m { display: none; }
    @media (max-width: 782px) { .types .m { display: block; font-weight: 600; } }
    .days { border: 0; display: flex; flex-wrap: wrap; gap: 4px 14px; }
    .days legend { font-weight: 600; margin-bottom: 4px; }
    .day { display: grid; grid-template-columns: 100px 1fr 1fr; gap: 12px; align-items: center; padding: 8px 0; border-bottom: 1px solid var(--border-soft); }
    .day span { display: flex; align-items: center; gap: 8px; }
    .day input { flex: 1; min-width: 0; }
    .savebar { position: sticky; bottom: 0; background: var(--bg); border-top: 1px solid var(--border); padding: 12px 0; z-index: 5; }
    .jump { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .postbox { scroll-margin-top: 44px; }
    @media (max-width: 700px) {
        .session { grid-template-columns: 1fr 1fr; }
        .session .name { grid-column: 1 / -1; }
        .day { grid-template-columns: 1fr; gap: 6px; }
    }
</style>
@endsection

@section('content')
    <h1 class="page">Booking Setup</h1>
    @if(config('mail.default') === 'log')<div class="notice error">Email is not set up yet, so confirmations and reminders are only written to the server log.</div>@endif

    <nav class="jump" aria-label="Sections">
        @foreach(['sessions' => 'Sessions and links', 'types' => 'Client types', 'hours' => 'Weekly hours', 'timeoff' => 'Time off', 'rules' => 'Rules', 'google' => 'Google Calendar', 'square' => 'Square', 'sms' => 'Text reminders'] as $anchor => $text)
            <a class="button" href="#{{ $anchor }}">{{ $text }}</a>
        @endforeach
    </nav>

    @if($services->isEmpty())
        <form method="post" action="{{ route('admin.booking.example') }}" style="margin-bottom:16px">@csrf
            <button class="button">Fill with example data</button> <span class="desc">Made-up sessions and hours to try things out, then replace with yours.</span>
        </form>
    @endif

    <form class="setup" method="post" action="{{ route('admin.booking.update') }}" autocomplete="off">
        @csrf @method('PUT')
        <div class="postbox"><h2>Online booking</h2><div class="inside">
            <label><input type="checkbox" name="enabled" value="1" @checked(Booking::enabled())> Clients can book on this website</label>
            <p class="desc">Every “Book a Session” button opens the website’s booking page. Off: it offers your Google or other booking link and the ways to pay. On: clients also pick a time on the website.</p>
        </div></div>

        <div class="postbox" id="sessions"><h2>Sessions, fees and Square payment links</h2><div class="inside">
            <p class="desc" style="margin-bottom:12px">The link and fee in the first box apply to everyone, every day. Add a row when a weekday or a client type pays differently. Days mean the day of the appointment. A row with its own fee needs its own link, unless Square is connected below.</p>
            <div id="session-list">
                @foreach($rows as $id => $row)
                    @include('admin.partials.booking-session', ['id' => $id, 'row' => $row])
                @endforeach
            </div>
            <template id="session-template">@include('admin.partials.booking-session', ['id' => '__ID__', 'row' => ['is_active' => true]])</template>
            <template id="link-template">@include('admin.partials.booking-link', ['id' => '__ID__', 'i' => '__I__', 'link' => []])</template>
            <button type="button" class="button" id="add-session">+ Add another session</button>
        </div></div>

        <div class="postbox" id="types"><h2>Client types (Regular, VIP and others)</h2><div class="inside">
            <p class="desc" style="margin-bottom:12px">The lowest order number is what new clients get. Fee and link are optional: leave them empty to use each session's own. You choose a client's type under Appointments.</p>
            @php
                $typeRows = old('types') ?? $types->mapWithKeys(fn ($t) => [$t->id => ['name' => $t->name, 'payment_link' => $t->payment_link, 'note' => $t->note, 'order' => $t->order,
                    'price' => $t->price_cents !== null ? number_format($t->price_cents / 100, 2, '.', '') : '']])->all();
            @endphp
            <table class="list cards types">
                <thead><tr><th>Type</th><th>Fee (CAD, optional)</th><th>Square link (optional)</th><th>Note</th><th class="narrow">Order</th><th class="check">Delete</th></tr></thead>
                <tbody id="type-list">
                    @foreach($typeRows as $id => $row)
                        @include('admin.partials.client-type', ['id' => $id, 'row' => $row])
                    @endforeach
                </tbody>
            </table>
            <template id="type-template">@include('admin.partials.client-type', ['id' => '__ID__', 'row' => ['order' => 9]])</template>
            <button type="button" class="button" id="add-type" style="margin-top:10px">+ Add a client type</button>
        </div></div>

        <div class="postbox" id="hours"><h2>Weekly hours (Kelowna time)</h2><div class="inside">
            <p class="desc">Two periods per day, so you can leave a lunch break. Leave empty for days off.</p>
            @foreach($days as $d => $day)
                <div class="day">
                    <strong>{{ $day }}</strong>
                    @for($i = 0; $i < 2; $i++)
                        @php $range = $hours->get($d)?->values()->get($i); @endphp
                        <span><input type="time" name="hours[{{ $d }}][{{ $i }}][opens]" value="{{ old('services') !== null ? old("hours.$d.$i.opens") : $range?->opens }}" aria-label="{{ $day }} opens {{ $i + 1 }}"> to
                            <input type="time" name="hours[{{ $d }}][{{ $i }}][closes]" value="{{ old('services') !== null ? old("hours.$d.$i.closes") : $range?->closes }}" aria-label="{{ $day }} closes {{ $i + 1 }}"></span>
                    @endfor
                </div>
            @endforeach
        </div></div>

        <div class="postbox" id="timeoff"><h2>Time off</h2><div class="inside">
            @foreach($blocked as $b)
                <p><label><input type="checkbox" name="unblock[]" value="{{ $b->id }}"> Remove:</label>
                    {{ $b->starts_at->setTimezone(Booking::timezone())->format('M j, g:i a') }} to {{ $b->ends_at->setTimezone(Booking::timezone())->format('M j, g:i a') }}</p>
            @endforeach
            <div class="fields"><label class="field">From <input type="datetime-local" name="block_from" value="{{ old('block_from') }}"></label> <label class="field">To <input type="datetime-local" name="block_to" value="{{ old('block_to') }}"></label></div>
        </div></div>

        <div class="postbox" id="rules"><h2>Rules and messages</h2><div class="inside fields">
            <label class="field">Time zone <input type="text" name="booking_timezone" value="{{ $v('booking_timezone') }}"></label>
            <label class="field">Minutes between sessions <input type="number" name="booking_buffer" value="{{ $v('booking_buffer') }}"></label>
            <label class="field">Start times every (minutes) <input type="number" name="booking_step" value="{{ $v('booking_step') }}"></label>
            <label class="field">Minimum notice (hours) <input type="number" name="booking_notice" value="{{ $v('booking_notice') }}"></label>
            <label class="field">Book up to (days ahead) <input type="number" name="booking_max_days" value="{{ $v('booking_max_days') }}"></label>
            <label class="field">Cancel or move until (hours before) <input type="number" name="booking_cancel_hours" value="{{ $v('booking_cancel_hours') }}"></label>
            <label class="field">Send reminder (hours before) <input type="number" name="booking_reminder_hours" value="{{ $v('booking_reminder_hours') }}"></label>
            <label class="field">Tell me about bookings at <input type="email" name="booking_notify_email" value="{{ $v('booking_notify_email') }}" placeholder="{{ S::get('contact_email') }}"></label>
            <label class="field">E-transfer instructions <input type="text" name="etransfer_note" value="{{ $v('etransfer_note') }}"></label>
        </div></div>

        <div class="postbox" id="google"><h2>Google Calendar</h2><div class="inside stack">
            <p>Share your calendar with the service account’s email address, with “Make changes to events”. Busy times then block online booking, and bookings appear in your calendar.</p>
            <label class="field">Calendar ID <input type="text" name="google_calendar_id" value="{{ $v('google_calendar_id') }}" placeholder="you@gmail.com"></label>
            <label class="field">Service account key (JSON) <textarea name="google_key" placeholder="{{ Secrets::get('google_key') ? 'A key is saved. Leave empty to keep it.' : '' }}"></textarea></label>
            @if(Secrets::get('google_key'))<label><input type="checkbox" name="remove_google_key" value="1"> Disconnect Google Calendar</label>@endif
            <label class="field">Calendar entry title <input type="text" name="booking_event_title" value="{{ $v('booking_event_title') ?: 'Appointment {ref}' }}"></label>
            <p class="desc">{ref} is the booking reference. Client names are not sent to Google.</p>
            <p class="desc">Moving or deleting one of these entries in Google moves or cancels the appointment, and the client is emailed.</p>
            <p class="desc">Using a Google appointment schedule too? In Google, set its time zone and hours to match the weekly hours above and leave “Check calendars for availability” on. Otherwise the two offer different times.</p>
        </div></div>

        <div class="postbox" id="square"><h2>Square (optional automatic payment updates)</h2><div class="inside stack">
            <p>The payment links above work on their own; you then record the payment yourself. With the details below, payments are read from your Square account and marked for you. Through your own link, the client must pay the exact fee with the email they booked with. A service with no link gets its own checkout for each booking.</p>
            <label class="field">Mode <select name="square_env"><option value="production">Live</option><option value="sandbox" @selected($v('square_env') === 'sandbox')>Sandbox (testing)</option></select></label>
            <label class="field">Location ID <input type="text" name="square_location" value="{{ $v('square_location') }}" placeholder="Leave empty: found from the token"></label>
            <label class="field">Access token <input type="password" name="square_token" autocomplete="new-password" placeholder="{{ Secrets::get('square_token') ? 'Saved. Leave empty to keep it.' : '' }}"></label>
            <label class="field">Webhook signature key <input type="password" name="square_webhook_key" autocomplete="new-password" placeholder="{{ Secrets::get('square_webhook_key') ? 'Saved. Leave empty to keep it.' : '' }}"></label>
            <p class="desc">Webhook address to enter in Square (events payment.updated and refund.updated): <code>{{ Square::webhookUrl() }}</code></p>
            @if(Secrets::get('square_token'))<label><input type="checkbox" name="remove_square_token" value="1"> Remove the access token</label>@endif
        </div></div>

        <div class="postbox" id="sms"><h2>Text reminders (optional)</h2><div class="inside stack">
            <p>Sent with the email reminder, only to clients who tick the box when booking. Needs your own <a href="https://www.twilio.com/en-us/sms/pricing/ca" target="_blank" rel="noreferrer">Twilio</a> account and number; Twilio charges for both. Leave empty to keep texts off.</p>
            <label class="field">Twilio Account SID <input type="text" name="sms_sid" value="{{ $v('sms_sid') }}" placeholder="AC…"></label>
            <label class="field">Twilio Auth Token <input type="password" name="sms_token" autocomplete="new-password" placeholder="{{ Secrets::get('sms_token') ? 'Saved. Leave empty to keep it.' : '' }}"></label>
            <label class="field">Sending number <input type="text" name="sms_from" value="{{ $v('sms_from') }}" placeholder="+1 and ten digits"></label>
            <label class="field">Message <input type="text" name="sms_text" maxlength="160" value="{{ $v('sms_text') ?: \App\Support\Sms::DEFAULT_TEXT }}"><small>{when} becomes the date and time.</small></label>
            <label class="field">Send a test text to (optional) <input type="text" name="sms_test" inputmode="tel"><small>Sent once when you save.</small></label>
            @if(Secrets::get('sms_token'))<label><input type="checkbox" name="remove_sms_token" value="1"> Turn text reminders off and remove the token</label>@endif
        </div></div>

        <div class="savebar"><button class="button button-primary">Save booking settings</button></div>
    </form>
@endsection

@section('scripts')
<script>
    (function () {
        // Never repeats a number already on the page, even after a failed save.
        var next = Date.now();
        document.getElementById('add-type').addEventListener('click', function () {
            document.getElementById('type-list').insertAdjacentHTML('beforeend', document.getElementById('type-template').innerHTML.replaceAll('__ID__', 'new_' + next++));
        });
        document.getElementById('session-list').addEventListener('click', function (event) {
            var add = event.target.closest('[data-add-link]');
            if (add) {
                var html = document.getElementById('link-template').innerHTML.replaceAll('__ID__', add.dataset.addLink).replaceAll('__I__', 'n' + next++);
                add.previousElementSibling.insertAdjacentHTML('beforeend', html);
            }
            if (event.target.closest('[data-remove-link]')) event.target.closest('.link-row').remove();
        });
        document.getElementById('add-session').addEventListener('click', function () {
            var html = document.getElementById('session-template').innerHTML.replaceAll('__ID__', 'new_' + next++);
            document.getElementById('session-list').insertAdjacentHTML('beforeend', html);
        });
    })();
</script>
@endsection
