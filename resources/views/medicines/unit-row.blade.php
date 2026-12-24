<tr>
    <td>
        <input type="hidden" name="units[{{ $key }}][id]" value="{{ $unit['id'] ?? '' }}">
        <input type="text" name="units[{{ $key }}][unit_name]" value="{{ $unit['unit_name'] ?? '' }}" maxlength="40" required aria-label="Unit name" data-unit-name>
    </td>
    <td><input type="number" name="units[{{ $key }}][conversion_factor]" value="{{ $unit['conversion_factor'] ?? '' }}" min="1" max="1000000" required aria-label="Base units contained" data-unit-factor></td>
    <td><input type="radio" name="default_sale_unit" value="{{ $key }}" aria-label="Sell in this unit by default" @checked((string) $defaultSale === (string) $key)></td>
    <td><input type="radio" name="default_purchase_unit" value="{{ $key }}" aria-label="Buy in this unit by default" @checked((string) $defaultPurchase === (string) $key)></td>
    <td><button type="button" class="button button-danger" data-remove-unit>Remove</button></td>
</tr>
