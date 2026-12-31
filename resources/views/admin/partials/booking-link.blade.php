@php
    $tiers = \App\Support\Booking::tiers();
    $tier = $link['tier'] ?? $tiers[0];
    $name = "services[$id][links][$i]";
@endphp
<div class="link-row">
    <label class="field">Client type <select name="{{ $name }}[tier]">
        @foreach(array_unique([...$tiers, $tier]) as $option)<option @selected($option === $tier)>{{ $option }}</option>@endforeach
    </select></label>
    <label class="field">Fee (CAD) <input type="number" step="0.01" name="{{ $name }}[price]" value="{{ $link['price'] ?? '' }}" placeholder="Same"></label>
    <fieldset class="wide days"><legend>Days (none ticked means every day)</legend>
        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d => $day)
            <label><input type="checkbox" name="{{ $name }}[days][]" value="{{ $d }}" @checked(in_array($d, $link['days'] ?? []))> {{ $day }}</label>
        @endforeach
    </fieldset>
    <label class="field wide">Square payment link <input type="text" inputmode="url" name="{{ $name }}[url]" value="{{ $link['url'] ?? '' }}" placeholder="https://square.link/u/…" spellcheck="false"></label>
    <div class="wide"><button type="button" class="button button-link-delete" data-remove-link>Remove this row</button></div>
</div>
