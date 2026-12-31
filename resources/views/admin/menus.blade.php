@extends('admin.layouts.admin')
@section('title', 'Menus')

@section('head')
<style>
    /* Six columns don't fit a phone or small tablet, so each link becomes a labelled block. */
    @media (max-width: 782px) {
        .list.menu-list, .menu-list tbody, .menu-list tr { display: block; white-space: normal; overflow: visible; }
        .menu-list thead { display: none; }
        .menu-list tr { padding: 10px 0; border-bottom: 1px solid var(--border); }
        .list.menu-list td { display: flex; align-items: center; gap: 10px; width: auto; min-height: 36px; padding: 4px 0; border: 0; text-align: left; }
        .list.menu-list td:empty { display: none; }
        .menu-list td::before { content: attr(data-label); flex: 0 0 92px; font-weight: 600; }
        .menu-list td input[type=text], .menu-list td input[type=number] { flex: 1; min-width: 0; }
    }
</style>
@endsection

@section('content')
    <h1 class="page">Menus</h1>

    <form method="POST" action="{{ route('admin.menus.save') }}">
        @csrf
        @foreach(['header' => ['Header navigation', $header], 'footer' => ['Footer links', $footer]] as $loc => [$title, $items])
            @php
                // After a refused save: put back what was typed, including links not yet saved.
                $typed = old('items', []);
                $items = $items->concat(collect($typed)->filter(fn ($row, $k) => str_starts_with((string) $k, 'new_') && ($row['location'] ?? '') === $loc)
                    ->keys()->map(fn ($k) => (object) ['id' => $k, 'label' => '', 'url' => '#', 'is_button' => false, 'is_active' => false, 'order' => 0]));
                foreach ($items as $item) {
                    if (isset($typed[$item->id])) {
                        $row = $typed[$item->id];
                        $item->label = $row['label'] ?? '';
                        $item->url = $row['url'] ?? '';
                        $item->order = $row['order'] ?? $item->order;
                        $item->is_button = ! empty($row['is_button']);
                        $item->is_active = ! empty($row['is_active']);
                    }
                }
            @endphp
            <div class="postbox">
                <h2>{{ $title }}</h2>
                <div class="inside">
                    <table class="list menu-list" data-loc="{{ $loc }}">
                        <thead>
                            <tr><th>Label</th><th>Link address</th>@if($loc === 'header')<th class="check">Button</th>@endif<th class="check">Visible</th><th class="narrow">Order</th><th class="check">Delete</th></tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                <tr>
                                    <td data-label="Label"><input type="text" name="items[{{ $item->id }}][label]" value="{{ $item->label }}" aria-label="Label of {{ $item->label }}"><input type="hidden" name="items[{{ $item->id }}][location]" value="{{ $loc }}"></td>
                                    <td data-label="Link address"><input type="text" name="items[{{ $item->id }}][url]" aria-label="Link address for {{ $item->label }}" value="{{ $item->url }}" placeholder="/services or https://…"></td>
                                    @if($loc === 'header')<td class="check" data-label="Button"><input type="checkbox" name="items[{{ $item->id }}][is_button]" aria-label="Show {{ $item->label }} as a button" value="1" @checked($item->is_button)></td>@endif
                                    <td class="check" data-label="Visible"><input type="checkbox" name="items[{{ $item->id }}][is_active]" aria-label="Show {{ $item->label }} on the website" value="1" @checked($item->is_active)></td>
                                    <td data-label="Order"><input type="number" name="items[{{ $item->id }}][order]" aria-label="Position of {{ $item->label }}" value="{{ $item->order }}"></td>
                                    <td class="check" data-label="Delete"><input type="checkbox" name="items[{{ $item->id }}][delete]" aria-label="Delete {{ $item->label }}" value="1"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p style="margin-top:12px"><button type="button" class="button" data-add="{{ $loc }}">+ Add link</button></p>
                </div>
            </div>
        @endforeach
        <p><button class="button button-primary" type="submit">Save menus</button></p>
    </form>
@endsection

@section('scripts')
<script>
    var n = Date.now(); // never repeats a row put back after a refused save
    document.querySelectorAll('[data-add]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var loc = btn.dataset.add, tbody = document.querySelector('table[data-loc="' + loc + '"] tbody'), k = 'new_' + (++n), p = 'items[' + k + ']';
            var tr = document.createElement('tr');
            tr.innerHTML = '<td data-label="Label"><input type="text" name="' + p + '[label]" placeholder="Label" aria-label="Label of new link"><input type="hidden" name="' + p + '[location]" value="' + loc + '"></td>' +
                '<td data-label="Link address"><input type="text" name="' + p + '[url]" value="#" aria-label="Link address of new link"></td>' +
                (loc === 'header' ? '<td class="check" data-label="Button"><input type="checkbox" name="' + p + '[is_button]" value="1" aria-label="Show new link as a button"></td>' : '') +
                '<td class="check" data-label="Visible"><input type="checkbox" name="' + p + '[is_active]" value="1" checked aria-label="Show new link on the website"></td>' +
                '<td data-label="Order"><input type="number" name="' + p + '[order]" value="' + (tbody.children.length + 1) + '" aria-label="Position of new link"></td><td></td>';
            tbody.appendChild(tr);
            tr.querySelector('input[type=text]').focus();
        });
    });
</script>
@endsection
