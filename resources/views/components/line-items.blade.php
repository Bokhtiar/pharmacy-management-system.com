@props(['lines', 'mode'])
{{-- Medicine picker with one table row per line. The slot holds the header cells and "row" the row template. --}}
<div class="card" data-line-items data-mode="{{ $mode }}" data-search-url="{{ route('medicines.search') }}">
    <div class="field picker">
        <label for="medicine-search">Add medicine</label>
        <input id="medicine-search" type="search" autocomplete="off" placeholder="Type a brand, generic or scan a barcode" data-picker-input aria-controls="medicine-results">
        <ul id="medicine-results" class="picker-results" data-picker-results hidden></ul>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Unit</th>{{ $slot }}<th scope="col"></th></tr></thead>
            <tbody data-line-body></tbody>
        </table>
    </div>
    <p class="muted" data-line-empty>No medicines added yet.</p>
    <template data-line-template>
        <tr>
            <td><span data-line-label></span><input type="hidden" data-field="medicine_id"></td>
            <td><select data-field="unit_id" aria-label="Unit" required></select></td>
            {{ $row }}
            <td><button type="button" class="button button-danger" data-line-remove>Remove</button></td>
        </tr>
    </template>
    <script type="application/json" data-line-initial>@json($lines)</script>
</div>
@once
    @push('scripts')
        <script src="{{ asset('js/line-items.js') }}" defer></script>
    @endpush
@endonce
