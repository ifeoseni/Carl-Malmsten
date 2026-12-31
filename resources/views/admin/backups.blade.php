@extends('admin.layouts.admin')
@section('title', 'Backups')

@php
    use App\Models\SiteSetting as S;
    use App\Support\Secrets;
@endphp

@section('content')
    <h1 class="page">Backups</h1>
    @unless(Secrets::get('backup_password'))<div class="notice error">No backup password is set, so copies on the server, which include client names and contact details, are not encrypted. Set one below.</div>@endunless
    @if(S::get('backup_error'))<div class="notice error">{{ S::get('backup_error') }}</div>@endif

    <form class="postbox" method="post" action="{{ route('admin.backups.update') }}" autocomplete="off">
        @csrf @method('PUT')
        <h2>Automatic backup by email</h2>
        <div class="inside" style="display:grid;gap:10px;max-width:460px">
            <label>Send to <input type="email" name="backup_email" value="{{ old('backup_email', S::get('backup_email')) }}"></label>
            <label>Every (days) <input type="number" name="backup_every" min="1" max="90" value="{{ old('backup_every', S::get('backup_every') ?: 1) }}"></label>
            <label>Time of day, Kelowna time <select name="backup_hour">@foreach(range(0, 23) as $h)<option value="{{ $h }}" @selected((int) old('backup_hour', S::get('backup_hour') ?? 23) === $h)>{{ date('g:00 a', mktime($h)) }}</option>@endforeach</select></label>
            <label>Backup password <input type="password" name="password" autocomplete="new-password" placeholder="{{ Secrets::get('backup_password') ? 'Set. Leave empty to keep it.' : 'At least 12 characters' }}"></label>
            <p class="desc">Backups contain client names and contact details, so they are encrypted with this password. Keep it somewhere safe: without it a backup cannot be opened. Open the zip with 7-Zip (Windows) or Keka (Mac).</p>
            <label>Your sign-in password <input type="password" name="current_password" required autocomplete="current-password"></label>
            <p><button class="button button-primary">Save</button></p>
        </div>
    </form>

    <div class="postbox"><h2>Backups on the server</h2><div class="inside">
        <form method="post" action="{{ route('admin.backups.create') }}" style="margin-bottom:12px">@csrf
            <button class="button">Back up now</button> <button class="button" name="email" value="1">Back up and email</button></form>
        @forelse($files as $f)
            @php $path = \App\Support\Backup::folder().'/'.$f; @endphp
            <p><a href="{{ route('admin.backups.download', $f) }}">{{ $f }}</a>
                <span class="desc">· {{ \Carbon\Carbon::createFromTimestamp(filemtime($path))->setTimezone(\App\Support\Booking::timezone())->format('M j, Y · g:i a') }} · {{ number_format(filesize($path) / 1048576, 1) }} MB · {{ str_starts_with($f, 'before-restore') ? 'copy taken before a restore' : 'backup' }}</span></p>
        @empty<p>None yet.</p>@endforelse
    </div></div>

    <form class="postbox" method="post" action="{{ route('admin.backups.restore') }}" enctype="multipart/form-data" onsubmit="return confirm('Replace the current website content and bookings with this backup?')">
        @csrf
        <h2>Restore</h2>
        <div class="inside" style="display:grid;gap:10px;max-width:460px">
            <label>A backup on the server <select name="file"><option value="">Choose…</option>@foreach($files as $f)<option>{{ $f }}</option>@endforeach</select></label>
            <label>or a backup from your computer (up to 100 MB) <input type="file" name="upload" accept=".zip"></label>
            <p class="desc">A larger backup, for example one with videos, has to be restored on the server by your developer.</p>
            <label>Password of that backup, if it differs from your current one <input type="password" name="backup_file_password" autocomplete="off"></label>
            <label>Your sign-in password <input type="password" name="current_password" required autocomplete="current-password"></label>
            <p><button class="button">Restore</button></p>
        </div>
    </form>
@endsection
