@extends('admin.layouts.admin')
@section('title', 'Customize Page')

@section('content')
    @php $fields = $tabs[$active]['fields']; @endphp

    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
        <h1 class="page">Customize Page</h1>
        <div style="display:flex;gap:8px">
            <button type="button" class="button" id="previewBtn">👁 Live preview</button>
            <a class="button" href="{{ route('home') }}" target="_blank">Open site ↗</a>
        </div>
    </div>

    <nav class="tabs">
        @foreach($tabs as $key => $tab)
            <a href="{{ route('admin.customize', ['tab' => $key]) }}" class="{{ $key === $active ? 'on' : '' }}">{{ $tab['label'] }}</a>
        @endforeach
    </nav>

    <div class="split" id="split">
        <div class="editor">
            <form class="postbox" method="POST" action="{{ route('admin.customize.update', $active) }}" enctype="multipart/form-data">
                @csrf
                <h2>{{ $tabs[$active]['label'] }}</h2>
                <div class="inside">
                    <table class="form-table">
                        @foreach($fields as $key => $f)
                            @php $value = \App\Models\SiteSetting::get($key); @endphp
                            <tr>
                                <th><label for="f_{{ $key }}">{{ $f['label'] }}</label></th>
                                <td>
                                    @switch($f['type'])
                                        @case('textarea')
                                            <textarea id="f_{{ $key }}" name="{{ $key }}" rows="3" @if(str_ends_with($key, '_body')) data-editor data-height="460px" @endif>{{ old($key, $value) }}</textarea>
                                            @break
                                        @case('links')
                                            @php
                                                $rows = old($key, \App\Support\Site::outsideLinks());
                                                $rows = array_pad(array_values($rows), max(count($rows) + 1, 2), []);
                                            @endphp
                                            <div data-links>
                                                @foreach($rows as $i => $row)
                                                    <div data-link style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:8px">
                                                        <input type="text" name="{{ $key }}[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="80" placeholder="Name, e.g. In person" aria-label="Booking link {{ $i + 1 }} name" style="flex:1 1 140px">
                                                        <input type="text" name="{{ $key }}[{{ $i }}][url]" value="{{ $row['url'] ?? '' }}" placeholder="https://…" aria-label="Booking link {{ $i + 1 }} address" style="flex:2 1 220px">
                                                    </div>
                                                @endforeach
                                            </div>
                                            <button type="button" class="button" data-add-link>Add another link</button>
                                            @break
                                        @case('checkbox')
                                            <input type="hidden" name="{{ $key }}" value="0">
                                            <label><input type="checkbox" id="f_{{ $key }}" name="{{ $key }}" value="1" @checked(old($key, $value) === '1')> On</label>
                                            @break
                                        @case('color')
                                            <div style="display:flex;gap:10px;align-items:center">
                                                <input type="color" id="f_{{ $key }}" name="{{ $key }}" value="{{ old($key, $value) }}" style="width:54px;height:36px;padding:2px;border:1px solid var(--field);border-radius:4px">
                                                <code>{{ $value }}</code>
                                            </div>
                                            @break
                                        @case('image')
                                            @if($value)<img class="imgprev" src="{{ preg_match('#^https?://#', $value) ? $value : asset($value) }}" alt="">@endif
                                            <input type="file" id="f_{{ $key }}" name="{{ $key }}" accept="image/*">
                                            <label style="display:block;margin-top:6px"><input type="checkbox" name="reset_{{ $key }}" value="1"> Reset to the original image</label>
                                            @break
                                        @default
                                            <input type="{{ $f['type'] === 'email' ? 'email' : 'text' }}" id="f_{{ $key }}" name="{{ $key }}" value="{{ old($key, $value) }}">
                                    @endswitch
                                    @isset($f['help'])<p class="desc">{{ $f['help'] }}</p>@endisset
                                </td>
                            </tr>
                        @endforeach
                    </table>
                    <p style="margin-top:14px;padding-top:14px;border-top:1px solid var(--border-soft)"><button class="button button-primary" type="submit">Save changes</button></p>
                </div>
            </form>
        </div>

        <aside class="preview" id="preview">
            <div class="pbar">
                <strong>Preview <span style="font-weight:400;opacity:.75">· last saved version</span></strong>
                <span>
                    <button type="button" data-w="1440" class="on">Desktop</button>
                    <button type="button" data-w="768">Tablet</button>
                    <button type="button" data-w="390">Phone</button>
                    <button type="button" id="wideBtn">⤢ Full width</button>
                </span>
                <button type="button" id="reloadBtn">↻ Refresh</button>
            </div>
            <div class="pframe"><iframe id="frame" title="Site preview" data-src="{{ route(in_array($active, ['individual', 'couples', 'men', 'about', 'fees', 'privacy', 'terms'], true) ? $active : 'home') }}"></iframe></div>
        </aside>
    </div>
@endsection

@section('scripts')
@if(in_array($active, ['privacy', 'terms']))
    @include('admin.partials.editor')
@endif
<script>
    (function () {
        var split = document.getElementById('split'), frame = document.getElementById('frame'), KEY = 'carl_preview_open';
        // The page is drawn at the real width of the device, then shrunk to fit, so the layout is what visitors see.
        var box = frame.parentElement, device = 1440;
        function fit() {
            var width = box.clientWidth, height = box.clientHeight;
            if (!width) return;
            var scale = Math.min(1, width / device);
            frame.style.width = device + 'px';
            frame.style.height = (height / scale) + 'px';
            frame.style.left = Math.max(0, (width - device * scale) / 2) + 'px';
            frame.style.transform = 'scale(' + scale + ')';
        }

        function set(on) {
            split.classList.toggle('preview-on', on);
            if (on && !frame.src) frame.src = frame.dataset.src;
            fit();
            try { localStorage.setItem(KEY, on ? '1' : '0'); } catch (e) {}
        }
        document.getElementById('previewBtn').addEventListener('click', function () { set(!split.classList.contains('preview-on')); });
        document.getElementById('reloadBtn').addEventListener('click', function () { frame.src = frame.dataset.src; });
        document.querySelectorAll('.pbar [data-w]').forEach(function (b) {
            b.addEventListener('click', function () {
                device = Number(b.dataset.w);
                document.querySelectorAll('.pbar [data-w]').forEach(function (x) { x.classList.toggle('on', x === b); });
                fit();
            });
        });
        document.getElementById('wideBtn').addEventListener('click', function () {
            var wide = split.classList.toggle('wide');
            this.textContent = wide ? '⤡ Show the form' : '⤢ Full width';
        });
        if (window.ResizeObserver) new ResizeObserver(fit).observe(box);
        try { if (localStorage.getItem(KEY) === '1') set(true); } catch (e) {}

        var add = document.querySelector('[data-add-link]');
        if (add) add.addEventListener('click', function () {
            var list = document.querySelector('[data-links]'), n = list.children.length;
            if (n >= 8) return;
            var row = list.lastElementChild.cloneNode(true);
            row.querySelectorAll('input').forEach(function (input) {
                input.value = '';
                input.name = input.name.replace(/\[\d+\]/, '[' + n + ']');
                input.setAttribute('aria-label', input.getAttribute('aria-label').replace(/\d+/, n + 1));
            });
            list.appendChild(row);
            row.querySelector('input').focus();
        });
    })();
</script>
@endsection
