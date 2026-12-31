<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New password ‹ Carl Malmsten</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    @include('admin.partials.tokens')
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { min-height: 100vh; background: var(--charcoal); display: flex; align-items: center; justify-content: center; padding: 20px; font: 14px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: var(--text); }
        .box { width: 100%; max-width: 360px; }
        .logo { text-align: center; margin-bottom: 20px; color: var(--on-dark); font-family: Georgia, serif; font-size: 24px; font-weight: 400; }
        .logo img { height: 70px; margin: 0 auto 10px; display: block; }
        form { background: var(--surface); padding: 26px; border-radius: 4px; box-shadow: 0 6px 24px var(--shadow); }
        label { display: block; font-weight: 600; margin: 0 0 4px; }
        input[type=email], input[type=password] { width: 100%; padding: 10px 12px; border: 1px solid var(--field); border-radius: 4px; font: inherit; margin-bottom: 16px; }
        input:focus { border-color: var(--forest); box-shadow: 0 0 0 1px var(--forest); outline: 0; }
        .row { display: flex; justify-content: space-between; align-items: center; }
        button { background: var(--forest); color: var(--on-accent); border: 0; padding: 9px 18px; border-radius: 3px; font: inherit; font-weight: 600; cursor: pointer; }
        button:hover { background: var(--forest-dark); }
        .err { background: var(--danger-bg); border-left: 4px solid var(--danger); padding: 8px 12px; margin-bottom: 16px; font-size: 13px; }
        .ok { background: var(--surface); border-left: 4px solid var(--success); padding: 8px 12px; margin-bottom: 14px; font-size: 13px; }
        a.back { display: block; padding: 6px 0; text-align: center; margin-top: 10px; color: var(--on-dark-soft); text-decoration: none; font-size: 13px; }
    </style>
</head>
<body>
    <main class="box">
        <h1 class="logo">@if($logo = \App\Models\SiteSetting::image('logo'))<img src="{{ $logo }}" alt="">@endif Carl Malmsten</h1>
        @if(session('status'))<div class="ok">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ isset($token) ? route('password.update') : route('password.email') }}">
            @csrf
            @if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email ?? '') }}" required autocomplete="username">
            @isset($token)
                <input type="hidden" name="token" value="{{ $token }}">
                <label for="password">New password (at least 8 characters)</label>
                <input type="password" id="password" name="password" required autocomplete="new-password">
                <label for="password_confirmation">The same password again</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                <button type="submit">Change password</button>
            @else
                <button type="submit">Email me a reset link</button>
            @endisset
        </form>
        <a class="back" href="{{ route('admin.login') }}">← Back to sign in</a>
    </main>
</body>
</html>
