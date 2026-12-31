<fieldset class="session">
    <label class="field name">Session name <input type="text" name="services[{{ $id }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="e.g. Individual counselling"></label>
    <label class="field">Minutes <input type="number" name="services[{{ $id }}][minutes]" value="{{ $row['minutes'] ?? '' }}" placeholder="50"></label>
    <label class="field">Fee (CAD) <input type="number" step="0.01" name="services[{{ $id }}][price]" value="{{ $row['price'] ?? '' }}"></label>
    <label class="field">Order <input type="number" name="services[{{ $id }}][order]" value="{{ $row['order'] ?? 0 }}"></label>
    <label class="field wide">Square payment link <input type="text" inputmode="url" name="services[{{ $id }}][payment_link]" value="{{ $row['payment_link'] ?? '' }}" placeholder="https://square.link/u/…" spellcheck="false"></label>
    <div class="wide">
        <div class="links">
            @foreach($row['links'] ?? [] as $i => $link)
                @include('admin.partials.booking-link', ['id' => $id, 'i' => $i, 'link' => $link])
            @endforeach
        </div>
        <button type="button" class="button" data-add-link="{{ $id }}" style="margin-top:8px">+ Different link by day or client type</button>
    </div>
    <div class="wide checks">
        <label><input type="checkbox" name="services[{{ $id }}][is_active]" value="1" @checked(! empty($row['is_active']))> Visible to clients</label>
        @if(is_numeric($id))<label><input type="checkbox" name="services[{{ $id }}][delete]" value="1" @checked(! empty($row['delete']))> Delete this session</label>@endif
    </div>
</fieldset>
