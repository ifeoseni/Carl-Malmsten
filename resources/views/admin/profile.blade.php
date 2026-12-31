@extends('admin.layouts.admin')
@section('title', 'Profile')

@section('content')
    <h1 class="page">Profile & Password</h1>

    <form class="postbox" method="POST" action="{{ route('admin.profile.update') }}">
        @csrf @method('PUT')
        <h2>Your details</h2>
        <div class="inside">
            <table class="form-table">
                <tr><th><label for="name">Name</label></th><td><input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required></td></tr>
                <tr><th><label for="email">Email</label></th><td><input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required></td></tr>
                <tr><th><label for="email_password">Your password</label></th><td><input type="password" id="email_password" name="current_password" autocomplete="current-password"><p class="desc">Needed only if you change the email.</p></td></tr>
            </table>
            <p><button class="button button-primary" type="submit">Update profile</button></p>
        </div>
    </form>

    <form class="postbox" method="POST" action="{{ route('admin.profile.password') }}">
        @csrf @method('PUT')
        <h2>Change password</h2>
        <div class="inside">
            <table class="form-table">
                <tr><th><label for="current_password">Current password</label></th><td><input type="password" id="current_password" name="current_password" required autocomplete="current-password"></td></tr>
                <tr><th><label for="password">New password</label></th><td><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"><p class="desc">At least 8 characters.</p></td></tr>
                <tr><th><label for="password_confirmation">Confirm new password</label></th><td><input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></td></tr>
            </table>
            <p><button class="button button-primary" type="submit">Change password</button></p>
        </div>
    </form>

    <div class="postbox">
        <h2>Two-step sign-in</h2>
        <div class="inside">
            @if(session('recovery_codes'))
                <p><strong>Save these recovery codes now.</strong> Each works once if you lose your phone. They are not shown again.</p>
                <pre style="margin:10px 0 16px;font-size:14px">{{ implode("\n", session('recovery_codes')) }}</pre>
            @endif

            @if($user->two_factor_confirmed_at)
                <p style="margin-bottom:10px">On. Signing in needs your password and a code from your authenticator app.</p>
                <form method="POST" action="{{ route('admin.mfa.disable') }}" style="max-width:320px">
                    @csrf @method('DELETE')
                    <label for="off_password">Current password</label>
                    <input type="password" id="off_password" name="current_password" required autocomplete="current-password">
                    <p style="margin-top:8px"><button class="button button-link-delete" type="submit">Turn off</button></p>
                </form>
            @elseif($user->two_factor_secret)
                <p>1. In an authenticator app (Google Authenticator, Microsoft Authenticator or your password manager), add an account with this key:</p>
                <p style="margin:8px 0"><code style="font-size:15px;word-break:break-all">{{ trim(chunk_split($user->two_factor_secret, 4, ' ')) }}</code></p>
                <p><a href="otpauth://totp/{{ rawurlencode('CarlMalmsten.ca:'.$user->email) }}?secret={{ $user->two_factor_secret }}&amp;issuer=CarlMalmsten.ca">Open in an authenticator app on this device</a></p>
                <form method="POST" action="{{ route('admin.mfa.confirm') }}" style="max-width:320px;margin-top:12px">
                    @csrf
                    <label for="code">2. Enter the 6-digit code it shows</label>
                    <input type="text" id="code" name="code" required inputmode="numeric" autocomplete="one-time-code">
                    <p style="margin-top:8px"><button class="button button-primary" type="submit">Turn on</button></p>
                </form>
            @else
                <p style="margin-bottom:10px">Off. Turn it on so a stolen password is not enough to change the website.</p>
                <form method="POST" action="{{ route('admin.mfa.enable') }}" style="max-width:320px">
                    @csrf
                    <label for="on_password">Current password</label>
                    <input type="password" id="on_password" name="current_password" required autocomplete="current-password">
                    <p style="margin-top:8px"><button class="button button-primary" type="submit">Set up</button></p>
                </form>
            @endif
        </div>
    </div>
@endsection
