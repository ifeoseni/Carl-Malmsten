<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') ‹ Carl Malmsten — Admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    @include('admin.partials.tokens')
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--bg); color: var(--text); font: 14px/1.55 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; }
        a { color: var(--link); }
        #bar { position: fixed; inset: 0 0 auto 0; height: 32px; background: var(--bar); color: var(--on-dark-soft); display: flex; justify-content: space-between; align-items: center; z-index: 1000; padding-right: 12px; }
        #bar .group { display: flex; align-items: center; height: 100%; }
        #bar a, #bar button { color: var(--on-dark-soft); text-decoration: none; padding: 0 10px; height: 32px; line-height: 32px; display: inline-flex; align-items: center; gap: 6px; background: none; border: 0; font: inherit; cursor: pointer; }
        #bar a:hover, #bar button:hover { background: var(--menu-hover); color: var(--highlight); }
        #bar #menu-toggle { display: none; }
        #side { position: fixed; top: 32px; left: 0; bottom: 0; width: 210px; background: var(--bar); overflow-y: auto; z-index: 900; padding-top: 8px; }
        #side a { display: flex; align-items: center; gap: 10px; padding: 9px 12px; color: var(--on-dark); text-decoration: none; font-size: 14px; }
        #side a:hover { background: var(--menu-hover); color: var(--highlight); }
        #side a.active { background: var(--link); color: var(--on-accent); font-weight: 600; }
        #side svg { width: 18px; height: 18px; flex: none; opacity: .85; }
        #side .sep { height: 1px; background: var(--raised); margin: 8px 12px; }
        #content { margin-left: 210px; padding: 52px 20px 40px; min-height: 100vh; }
        .wrap { max-width: 1040px; }
        h1.page { font-size: 24px; font-weight: 600; letter-spacing: -.01em; line-height: 1.25; margin: 6px 0 16px; text-wrap: balance; }
        .notice { background: var(--success-bg); color: var(--success-text); border: 1px solid var(--success-line); border-radius: 8px; padding: 12px 16px; margin: 0 0 16px; font-weight: 600; }
        .notice.error { background: var(--danger-bg); color: var(--danger); border-color: var(--danger-line); }
        .postbox { background: var(--surface); border-radius: 10px; border: 1px solid var(--border-soft); box-shadow: 0 1px 2px var(--shadow-faint); margin-bottom: 18px; }
        .postbox > h2 { font-size: 15px; padding: 12px 18px; border-bottom: 1px solid var(--border-soft); }
        .inside { padding: 16px 18px; }
        .button { display: inline-flex; align-items: center; gap: 6px; font: inherit; min-height: 36px; padding: 0 14px; border: 1px solid var(--border); border-radius: 6px; background: var(--surface-soft); color: var(--text); cursor: pointer; text-decoration: none; }
        .button:hover { border-color: var(--link); color: var(--link); background: var(--border-soft); }
        .button-primary { background: var(--link); border-color: var(--link); color: var(--on-accent); }
        .button-primary:hover { background: var(--link-hover); border-color: var(--link-hover); color: var(--on-accent); }
        .button-link-delete { color: var(--danger); }
        input[type=text], input[type=url], input[type=email], input[type=password], input[type=number], textarea, select { width: 100%; padding: 7px 10px; border: 1px solid var(--field); border-radius: 4px; font: inherit; font-size: 14px; background: var(--surface); color: var(--text); }
        textarea { resize: vertical; min-height: 70px; line-height: 1.5; }
        input:focus, textarea:focus, select:focus { border-color: var(--link); box-shadow: 0 0 0 1px var(--link); outline: 0; }
        input[type=search], input[type=date], input[type=time], input[type=datetime-local] { min-height: 36px; padding: 6px 10px; border: 1px solid var(--field); border-radius: 4px; font: inherit; background: var(--surface); color: var(--text); }
        input[type=text], input[type=url], input[type=email], input[type=password], input[type=number], select { min-height: 38px; }
        input[type=checkbox], input[type=radio] { accent-color: var(--forest); width: 16px; height: 16px; vertical-align: -3px; margin-right: 4px; }
        :focus-visible { outline: 2px solid var(--forest); outline-offset: 2px; }
        #bar :focus-visible, #side :focus-visible { outline-color: var(--highlight); outline-offset: -2px; }
        ::selection { background: var(--success-bg); color: var(--ink); }
        a { text-underline-offset: 2px; }
        .list, .appt, .stats, .summary { font-variant-numeric: tabular-nums; }
        .button[aria-busy=true] { opacity: .65; cursor: progress; }
        .row-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: end; }
        .row-actions label { display: grid; gap: 4px; font-size: 13px; font-weight: 600; }
        .row-actions select, .row-actions input { width: auto; min-width: 190px; }
        .page-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; }
        .page-head h1.page { margin: 0; }
        .columns { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 18px; align-items: start; margin-bottom: 18px; }
        .columns > .postbox { margin: 0; }
        .plain { list-style: none; }
        .plain li { display: flex; gap: 10px; align-items: baseline; padding: 6px 0; }
        .plain li + li { border-top: 1px solid var(--border-soft); }
        .plain .pill { flex: none; }
        .agenda time { flex: none; width: 150px; font-weight: 600; }
        .inside > .row-actions { margin-top: 12px; }
        .side-group { display: block; padding: 14px 12px 4px; color: var(--on-dark-soft); font-size: 12px; font-weight: 600; }
        @media (prefers-reduced-motion: reduce) { * { transition: none !important; } }
        .form-table { width: 100%; border-collapse: collapse; }
        .form-table th { width: 200px; text-align: left; vertical-align: top; padding: 16px 12px 16px 0; font-size: 14px; }
        .form-table td { padding: 12px 0; vertical-align: top; }
        .form-table tr + tr { border-top: 1px solid var(--border-soft); }
        .desc { color: var(--text-soft); font-size: 13px; margin-top: 6px; max-width: 72ch; }
        .tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 18px; }
        .tabs a { padding: 7px 14px; border: 1px solid var(--border-soft); border-radius: 999px; background: var(--surface); color: var(--text-soft); font-weight: 600; text-decoration: none; }
        .tabs a:hover { border-color: var(--link); color: var(--link); }
        .tabs a.on { background: var(--forest); border-color: var(--forest); color: var(--on-accent); }
        .list { width: 100%; border-collapse: collapse; }
        .list th, .list td { padding: 8px 10px; border-bottom: 1px solid var(--border-soft); text-align: left; vertical-align: top; }
        .list th { background: var(--surface-soft); font-weight: 600; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; color: var(--text-soft); }
        .list .narrow { width: 70px; } .list .check { width: 70px; text-align: center; }
        .imgprev { display: block; max-width: 260px; max-height: 150px; border: 1px solid var(--border); background: var(--raised); padding: 6px; margin-bottom: 8px; }
        .imgprev.icon { max-height: 56px; max-width: 120px; margin: 0 0 6px; }
        .split { display: flex; gap: 20px; align-items: flex-start; }
        .split .editor { flex: 1; min-width: 0; }
        .split.preview-on .editor { flex: 0 0 46%; max-width: 46%; }
        .preview { display: none; flex: 1; min-width: 0; position: sticky; top: 44px; height: calc(100vh - 60px); background: var(--bar); border-radius: 6px; flex-direction: column; overflow: hidden; box-shadow: 0 8px 24px var(--shadow); }
        .split.preview-on .preview { display: flex; }
        .preview .pbar { display: flex; justify-content: space-between; align-items: center; gap: 8px; background: var(--raised); padding: 8px 12px; color: var(--on-accent); font-size: 12px; flex-wrap: wrap; }
        .preview .pbar button { background: var(--bar); border: 0; color: var(--on-dark-soft); padding: 4px 10px; border-radius: 3px; cursor: pointer; font-size: 11px; }
        .preview .pbar button.on { background: var(--link); color: var(--on-accent); }
        .preview .pframe { flex: 1; position: relative; overflow: hidden; background: var(--bar); min-height: 0; }
        .preview iframe { position: absolute; top: 0; left: 0; border: 0; background: var(--surface); transform-origin: 0 0; }
        .split.preview-on.wide .editor { display: none; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; margin-bottom: 18px; }
        .stat { background: var(--surface); border: 1px solid var(--border); padding: 14px 18px; }
        .stat b { display: block; font-size: 26px; font-weight: 400; }
        .grid2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; }
        .grid2 a { display: block; padding: 12px 14px; background: var(--surface-soft); border: 1px solid var(--border); text-decoration: none; font-weight: 600; }
        .grid2 a:hover { background: var(--surface); border-color: var(--link); }
        .grid2 span { display: block; font-weight: 400; color: var(--muted); font-size: 12px; }
        .section-title { font-size: 15px; margin: 4px 0 10px; }
        .tasks { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; margin-bottom: 22px; }
        .tasks a { display: block; padding: 16px 18px; background: var(--surface); border: 1px solid var(--border); border-radius: 8px; text-decoration: none; }
        .tasks a:hover, .tasks a:focus-visible { border-color: var(--link); box-shadow: 0 4px 14px var(--shadow-faint); }
        .tasks strong { display: block; font-size: 16px; }
        .tasks span { display: block; color: var(--muted); font-size: 13px; }
        .pill { display: inline-block; min-width: 52px; text-align: center; padding: 1px 8px; border-radius: 999px; background: var(--draft-bg); color: var(--draft-text); font-size: 12px; font-weight: 600; }
        .pill.live { background: var(--success-bg); color: var(--success-text); }
        .writing { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 20px; align-items: start; margin-bottom: 14px; }
        .label { display: block; font-weight: 600; margin: 14px 0 5px; }
        .label .desc { font-weight: 400; }
        .title-input { font-size: 22px !important; }
        .postbox .inside > p { margin-bottom: 10px; }
        details.postbox > summary { cursor: pointer; font-weight: 600; padding: 10px 14px; }
        @media (max-width: 1000px) { .writing { grid-template-columns: minmax(0, 1fr); } }
        .toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 14px; }
        .address { display: block; color: var(--muted); font-size: 12px; overflow-wrap: anywhere; white-space: normal; }
        .permalink { margin-top: 8px; color: var(--muted); overflow-wrap: anywhere; }
        .permalink span { color: var(--text); font-weight: 600; margin-right: 8px; }
        .list td { vertical-align: middle; }
        .list tbody tr:hover { background: var(--surface-soft); }
        .actions .button { margin: 2px 4px 2px 0; }
        .pager { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-top: 14px; }
        .pager .numbers { display: flex; flex-wrap: wrap; gap: 4px; }
        @media (max-width: 782px) {
            .list.cards { display: block; white-space: normal; }
            .list.cards thead { display: none; }
            .list.cards tbody, .list.cards tr, .list.cards td { display: block; width: 100%; }
            .list.cards tr { padding: 10px 0; border-bottom: 1px solid var(--border-soft); }
            .list.cards td { border: 0; padding: 3px 0; }
            .list.cards td.actions { display: flex; flex-wrap: wrap; }
        }
        @media (max-width: 960px) { .split.preview-on { flex-direction: column; } .split.preview-on .editor { flex: 1; max-width: none; width: 100%; } .preview { position: static; flex: none; width: 100%; height: 520px; } }
        @media (max-width: 782px) {
            #bar #menu-toggle { display: inline-flex; }
            #side { transform: translateX(-100%); transition: transform .2s cubic-bezier(.2,.8,.2,1); width: 240px; }
            .tabs { flex-wrap: nowrap; overflow-x: auto; padding-bottom: 6px; }
            .tabs a { flex: none; }
            .agenda li { flex-wrap: wrap; }
            .button, input[type=text], input[type=email], input[type=password], input[type=number], input[type=search], select { min-height: 44px; }
            body.menu-open #side { transform: none; }
            #content { margin-left: 0; padding: 52px 12px 30px; }
            .form-table, .form-table tbody, .form-table tr, .form-table th, .form-table td { display: block; width: 100%; }
            .form-table th { padding: 12px 0 2px; }
            .list { display: block; overflow-x: auto; white-space: nowrap; }
            #bar .hide-sm { display: none !important; }
        }
    </style>
    @yield('head')
</head>
<body>
    <header id="bar">
        <div class="group">
            <button id="menu-toggle" type="button" aria-label="Menu">☰</button>
            <a href="{{ route('admin.dashboard') }}"><strong>Carl Malmsten</strong></a>
            <a href="{{ route('home') }}" target="_blank" class="hide-sm">Visit site ↗</a>
            @if(Auth::user()->allows('content'))<a href="{{ route('admin.customize') }}" class="hide-sm">Customize</a>@endif
        </div>
        <div class="group">
            <a href="{{ route('admin.profile') }}" class="hide-sm">Howdy, <strong>{{ Auth::user()->name }}</strong></a>
            <form action="{{ route('admin.logout') }}" method="POST">@csrf<button type="submit">Log out</button></form>
        </div>
    </header>

    <nav id="side" aria-label="Admin">
        @php
            $icons = [
                'dash' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
                'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
                'menu' => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
                'card' => '<rect x="3" y="4" width="18" height="16" rx="2"/><line x1="3" y1="10" x2="21" y2="10"/>',
                'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
                'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
            ];
            // [heading => [route, label, icon, active pattern, area]]
            $menu = [
                '' => [['admin.dashboard', 'Dashboard', 'dash', 'admin.dashboard', null]],
                'Bookings' => [
                    ['admin.appointments', 'Appointments', 'calendar', 'admin.appointments*', 'appointments'],
                    ['admin.booking', 'Booking Setup', 'clock', 'admin.booking*', 'owner'],
                    ['admin.payments', 'Payments', 'card', 'admin.payments*', 'owner'],
                ],
                'Website' => [
                    ['admin.customize', 'Customize Page', 'edit', 'admin.customize*', 'content'],
                    ['admin.pages.index', 'Pages & Resources', 'file', 'admin.pages*', 'content'],
                    ['admin.services', 'Service Cards', 'card', 'admin.services*', 'content'],
                    ['admin.menus', 'Menus', 'menu', 'admin.menus*', 'content'],
                ],
                'Account' => [
                    ['admin.accounts', 'People with access', 'people', 'admin.accounts*', 'owner'],
                    ['admin.backups', 'Backups', 'archive', 'admin.backups*', 'owner'],
                    ['admin.profile', 'Profile & Password', 'user', 'admin.profile*', null],
                ],
            ];
            $icons += [
                'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
                'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
                'file' => '<path d="M14 3H6v18h12V7z"/><path d="M14 3v4h4M9 13h6M9 17h6"/>',
                'people' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20a6 6 0 0 1 12 0M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5a6 6 0 0 1 3 5.5"/>',
                'archive' => '<rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v11h14V9M10 13h4"/>',
            ];
            $show = fn ($item) => ($item[0] !== 'admin.payments' || config('payments.stripe')) && (! $item[4] || Auth::user()->allows($item[4]));
        @endphp
        @foreach($menu as $group => $items)
            @php $items = array_filter($items, $show); @endphp
            @if($group && $items)<span class="side-group">{{ $group }}</span>@endif
            @foreach($items as [$route, $label, $icon, $match])
                <a href="{{ route($route) }}" class="{{ request()->routeIs($match) ? 'active' : '' }}" @if(request()->routeIs($match)) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>{{ $label }}
                </a>
            @endforeach
        @endforeach
        <div class="sep"></div>
        <a href="{{ route('home') }}" target="_blank"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">{!! $icons['eye'] !!}</svg>View website</a>
    </nav>

    <main id="content">
        <div class="wrap">
            @if(session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="notice error" role="alert">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
            @yield('content')
        </div>
    </main>

    <script>
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-copy]');
            if (!button || !navigator.clipboard) return;
            navigator.clipboard.writeText(button.dataset.copy).then(function () {
                var label = button.textContent;
                button.textContent = 'Copied ✓';
                setTimeout(function () { button.textContent = label; }, 1500);
            });
        });
        document.addEventListener('submit', function (event) {
            var ticked = event.target.querySelectorAll('input[type=checkbox][name$="[delete]"]:checked, input[type=checkbox][name="unblock[]"]:checked');
            if (ticked.length && !window.confirm('Remove the ' + ticked.length + ' ticked item' + (ticked.length > 1 ? 's' : '') + '? This cannot be undone.')) {
                event.preventDefault();
            }
        });
        // On a phone the section tabs scroll sideways; show the one that is open.
        var tab = document.querySelector('.tabs a.on');
        if (tab) tab.parentNode.scrollLeft = tab.offsetLeft - tab.parentNode.offsetLeft - 12;
        // One press is enough: a second would repeat a move, a payment or an invitation.
        document.addEventListener('submit', function (event) {
            var form = event.target;
            if (event.defaultPrevented || form.method === 'get') return;
            if (form.dataset.sent) { event.preventDefault(); return; }
            form.dataset.sent = '1';
            if (event.submitter) event.submitter.setAttribute('aria-busy', 'true');
        });
        window.addEventListener('pageshow', function (event) {
            if (event.persisted && document.querySelector('form[data-sent]')) window.location.reload();
        });
        document.getElementById('menu-toggle').addEventListener('click', function () { document.body.classList.toggle('menu-open'); });
        document.getElementById('content').addEventListener('click', function () { document.body.classList.remove('menu-open'); });
    </script>
    @yield('scripts')
</body>
</html>
