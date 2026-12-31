<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Two-step sign-in ‹ Carl Malmsten</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}">
    @include('admin.partials.tokens')
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { min-height: 100vh; background: var(--charcoal); display: grid; place-items: center; padding: 20px; font: 15px/1.5 system-ui, sans-serif; color: var(--ink); }
        form { width: min(360px, 100%); background: var(--surface); padding: 26px; border-radius: 4px; }
        label { display: block; font-weight: 600; margin-bottom: 4px; }
        p { margin-bottom: 14px; }
        input { width: 100%; padding: 11px 12px; border: 1px solid var(--field); border-radius: 4px; font: inherit; letter-spacing: .08em; }
        button { width: 100%; min-height: 44px; margin-top: 16px; background: var(--deep-bronze); color: var(--on-accent); border: 0; border-radius: 3px; font: 600 15px system-ui, sans-serif; cursor: pointer; }
        .err { background: var(--danger-bg); padding: 8px 12px; margin-bottom: 14px; }
    </style>
</head>
<body>
    <form method="POST" action="{{ route('admin.two-factor.verify') }}">
        @csrf
        @if($errors->any())<p class="err" role="alert">{{ $errors->first() }}</p>@endif
        <label for="code">Sign-in code</label>
        <p>Enter the 6-digit code from your authenticator app, or one of your recovery codes.</p>
        <input type="text" id="code" name="code" required autofocus autocomplete="one-time-code" autocapitalize="off" spellcheck="false">
        <button type="submit">Verify</button>
    </form>
</body>
</html>
