@extends('admin.layouts.admin')
@section('title', 'People with access')

@php $roles = \App\Models\User::ROLES; @endphp

@section('content')
    <h1 class="page">People with access</h1>
    <p class="desc" style="margin-bottom:12px">Give each person their own account. Never share your password or sign-in code.</p>

    @foreach($users as $u)
        <div class="postbox">
            <h2>{{ $u->name }} · {{ $u->email }}</h2>
            <div class="inside">
                <p><span class="pill live">{{ $roles[$u->role][0] ?? $u->role }}</span> {{ $roles[$u->role][1] ?? '' }}. Two-step sign-in {{ $u->two_factor_confirmed_at ? 'is on' : 'is off' }}.</p>
                @if($u->is(auth()->user()))
                    <p class="desc">This is you. Change your name or password under <a href="{{ route('admin.profile') }}">Profile &amp; Password</a>.</p>
                @else
                    <details>
                        <summary class="button">Change or remove</summary>
                        <form class="row-actions" method="post" action="{{ route('admin.accounts.update', $u) }}" style="margin-top:14px">
                            @csrf @method('PUT')
                            <label>Level<select name="role">@foreach($roles as $key => [$label])<option value="{{ $key }}" @selected($u->role === $key)>{{ $label }}</option>@endforeach</select></label>
                            <label>Your password<input type="password" name="current_password" required autocomplete="current-password"></label>
                            <button class="button button-primary">Change level</button>
                            <button class="button" name="invite" value="1">Send sign-in link</button>
                        </form>
                        <form class="row-actions" method="post" action="{{ route('admin.accounts.destroy', $u) }}" style="margin-top:14px" onsubmit="return confirm('Remove this account? They will be signed out.')">
                            @csrf @method('DELETE')
                            <label>Your password<input type="password" name="current_password" required autocomplete="current-password"></label>
                            <button class="button button-link-delete">Remove account</button>
                        </form>
                    </details>
                @endif
            </div>
        </div>
    @endforeach

    <form class="postbox" method="post" action="{{ route('admin.accounts.store') }}">
        @csrf
        <h2>Add a person</h2>
        <div class="inside" style="display:grid;gap:10px;max-width:460px">
            <label>Name<br><input type="text" name="name" value="{{ old('name') }}" required></label>
            <label>Email address<br><input type="email" name="email" value="{{ old('email') }}" required></label>
            <label>Level<br><select name="role">@foreach($roles as $key => [$label, $help])<option value="{{ $key }}" @selected(old('role', 'bookings') === $key)>{{ $label }}: {{ $help }}</option>@endforeach</select></label>
            <label>Your password<br><input type="password" name="current_password" required autocomplete="current-password"></label>
            <p><button class="button button-primary">Add and email a sign-in link</button></p>
        </div>
    </form>
@endsection
