@extends('admin.layouts.admin')
@section('title', 'Dashboard')

@section('content')
    @php $me = Auth::user(); @endphp
    <div class="page-head">
        <h1 class="page">Welcome, {{ $me->name }}</h1>
        <div class="row-actions">
            @if($me->allows('appointments'))<a class="button button-primary" href="{{ route('admin.appointments', ['add' => 1]) }}">Add an appointment</a>@endif
            @if($me->allows('content'))
                <a class="button" href="{{ route('admin.pages.create', ['type' => 'resource']) }}">Write an article</a>
                <a class="button" href="{{ route('admin.pages.create', ['type' => 'landing']) }}">Make a landing page</a>
            @endif
        </div>
    </div>

    @if($me->allows('appointments') || $me->isOwner())
    <div class="columns">
        @if($me->allows('appointments'))
        <div class="postbox">
            <h2>Coming up</h2>
            <div class="inside">
                @if($upcoming->isEmpty())
                    <p>No upcoming appointments.</p>
                @else
                    <ul class="plain agenda">
                        @foreach($upcoming as $a)
                            <li><time datetime="{{ $a->starts_at->toIso8601String() }}">{{ $a->localStart()->format('D M j · g:i a') }}</time><span><strong>{{ $a->name }}</strong><br>{{ $a->service_name }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <div class="row-actions">
                    <a class="button" href="{{ route('admin.appointments') }}">All appointments</a>
                    @if($unpaid)<a class="button" href="{{ route('admin.appointments', ['show' => 'unpaid']) }}">{{ $unpaid }} awaiting payment</a>@endif
                </div>
            </div>
        </div>
        @endif

        @if($me->isOwner())
        <div class="postbox">
            <h2>Is everything working?</h2>
            <div class="inside">
                <ul class="plain">
                    @foreach($health as [$label, $ok, $link])
                        <li><span class="pill {{ $ok ? 'live' : '' }}">{{ $ok ? 'OK' : 'Check' }}</span><a href="{{ $link }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
                <form class="row-actions" method="post" action="{{ route('admin.test-email') }}">@csrf<button class="button">Send me a test email</button></form>
            </div>
        </div>
        @endif
    </div>
    @endif

    @if($me->isOwner())
        @php
        $checks = [
            ['Add your booking link', (bool) \App\Support\Site::bookingLinks(), route('admin.customize', ['tab' => 'booking'])],
            ['Upload your approved portrait', str_starts_with((string) \App\Models\SiteSetting::get('hero_image'), 'storage/'), route('admin.customize', ['tab' => 'home'])],
            ['Show a contact email', (bool) \App\Models\SiteSetting::get('contact_email'), route('admin.customize', ['tab' => 'booking'])],
            ['Turn on two-step sign-in', Auth::user()->two_factor_confirmed_at !== null, route('admin.profile')],
            ['Publish details for Google (structured data)', \App\Models\SiteSetting::get('structured_data') === '1', route('admin.customize', ['tab' => 'seo'])],
        ];
            $done = collect($checks)->where(1, true)->count();
        @endphp
        @if($done < count($checks))
        <div class="postbox">
            <h2>Before launch: {{ $done }} of {{ count($checks) }} done</h2>
            <div class="inside">
                <ul class="plain">
                    @foreach($checks as [$label, $ok, $link])
                        <li><span class="pill {{ $ok ? 'live' : '' }}">{{ $ok ? 'Done' : 'To do' }}</span><a href="{{ $link }}">{{ $label }}</a></li>
                    @endforeach
                </ul>
                <p class="desc">Also read and approve the <a href="{{ route('admin.customize', ['tab' => 'privacy']) }}">privacy policy</a> and <a href="{{ route('admin.customize', ['tab' => 'terms']) }}">terms</a>.</p>
            </div>
        </div>
        @endif
    @endif

    @php
        $sitePages = [['Home', 'home', 'home'], ['Individual Work', 'individual', 'individual'], ['CouplesWork', 'couples', 'couples'], ['MensWork', 'men', 'men'],
            ['About', 'about', 'about'], ['Fees & Booking', 'fees', 'fees'], ['Privacy Policy', 'privacy', 'privacy'], ['Terms of Use', 'terms', 'terms']];
    @endphp
    @if(Auth::user()->allows('content'))
    <div class="postbox" id="website-pages">
        <h2>My website pages</h2>
        <div class="inside">
            <table class="list cards">
                <thead><tr><th>Page and web address</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach($sitePages as [$label, $route, $tab])
                        <tr>
                            <td><strong>{{ $label }}</strong><span class="address">{{ route($route) }}</span></td>
                            <td class="actions">
                                <a class="button" href="{{ route('admin.customize', ['tab' => $tab]) }}">Edit words</a>
                                <a class="button" href="{{ route($route) }}" target="_blank">View ↗</a>
                                <button type="button" class="button" data-copy="{{ route($route) }}">Copy link</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @endif

    @if($pages->isNotEmpty())
        <div class="postbox">
            <h2>Recently edited</h2>
            <div class="inside">@include('admin.partials.page-list')<p style="margin-top:10px"><a href="{{ route('admin.pages.index') }}">See all pages and articles →</a></p></div>
        </div>
    @endif

    @if($me->isOwner())<p><a class="button" href="{{ route('admin.export') }}">Download a copy of my content</a></p>@endif
@endsection
