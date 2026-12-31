<tr>
    <td><span class="m">Type</span><input type="text" name="types[{{ $id }}][name]" value="{{ $row['name'] ?? '' }}" maxlength="30" aria-label="Type name" placeholder="e.g. Student"></td>
    <td><span class="m">Fee (CAD, optional)</span><input type="number" step="0.01" min="0" name="types[{{ $id }}][price]" value="{{ $row['price'] ?? '' }}" aria-label="Fee" placeholder="Session fee"></td>
    <td><span class="m">Square link (optional)</span><input type="text" inputmode="url" name="types[{{ $id }}][payment_link]" value="{{ $row['payment_link'] ?? '' }}" aria-label="Square link"></td>
    <td><span class="m">Note</span><input type="text" name="types[{{ $id }}][note]" value="{{ $row['note'] ?? '' }}" aria-label="Note"></td>
    <td><span class="m">Order</span><input type="number" name="types[{{ $id }}][order]" value="{{ $row['order'] ?? 0 }}" aria-label="Order"></td>
    <td class="check">@if(is_numeric($id))<label><input type="checkbox" name="types[{{ $id }}][delete]" value="1" @checked(! empty($row['delete']))> <span class="m">Delete</span></label>@endif</td>
</tr>
