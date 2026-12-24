@extends('layouts.app')

@section('title', 'Stock')

@section('content')
    @include('stock.tabs')

    <div class="toolbar">
        <form method="GET" class="actions" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Brand, generic or barcode" aria-label="Search medicines" maxlength="100">
            <select name="level" aria-label="Stock level">
                <option value="">All</option>
                <option value="low" @selected(request('level') === 'low')>Low stock</option>
                <option value="out" @selected(request('level') === 'out')>Out of stock</option>
            </select>
            <button type="submit" class="button button-secondary">Show</button>
        </form>
        @if ($canAdd)
            <a class="button" href="{{ route('purchases.create') }}">Receive an invoice (many items)</a>
        @endif
    </div>

    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Rack</th><th scope="col" class="number">In stock</th><th scope="col">Next expiry</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($medicines as $medicine)
                    @php($stock = (int) $medicine->stock_base)
                    <tr>
                        <td><strong>{{ $medicine->label() }}</strong><br><span class="muted">{{ $medicine->generic_name }}</span></td>
                        <td>{{ $medicine->rack?->code }}</td>
                        <td class="number">{{ $stock }} {{ $medicine->base_unit_name }}</td>
                        <td>{{ $medicine->next_expiry ? \Illuminate\Support\Carbon::parse($medicine->next_expiry)->format('M Y') : '–' }}</td>
                        <td>
                            @if ($stock === 0)<span class="badge badge-danger">Out of stock</span>
                            @elseif ($stock <= $medicine->reorder_level_base)<span class="badge badge-warn">Low</span>
                            @else<span class="badge">OK</span>@endif
                        </td>
                        <td>
                            <div class="actions">
                                @if ($canAdd)<button type="button" class="button" data-add-stock="{{ json_encode(\App\Support\LineItems::medicine($medicine, true)) }}">+ Add stock</button>@endif
                                <a class="button button-secondary" href="{{ route('batches.index', ['q' => $medicine->brand_name]) }}">Batches</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">No medicines found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $medicines->links() }}

    @if ($canAdd)
        <x-dialog id="add-stock-dialog" title="Add stock">
            <p><strong data-stock-medicine></strong></p>
            <form method="POST" action="{{ route('purchases.store') }}" data-stock-form data-default-supplier="{{ $lastSupplierId }}">
                @csrf
                <input type="hidden" name="purchase_date" value="{{ today()->format('Y-m-d') }}">
                <input type="hidden" name="payment_method" value="CASH">
                <input type="hidden" name="lines[0][medicine_id]" data-stock="medicine_id">
                <div class="grid">
                    <div class="field"><label for="stock-qty">Quantity *</label><input id="stock-qty" type="number" name="lines[0][qty_in_unit]" min="1" step="1" required></div>
                    <div class="field"><label for="stock-unit">Unit *</label><select id="stock-unit" name="lines[0][unit_id]" required></select></div>
                    <div class="field"><label for="stock-price">Buying price per <span data-stock-unit></span> *</label><input id="stock-price" type="number" name="lines[0][purchase_price_per_unit]" min="0" step="0.01" required></div>
                    <div class="field"><label for="stock-mrp">Selling price (MRP) per <span data-stock-unit></span> *</label><input id="stock-mrp" type="number" name="lines[0][mrp_per_unit]" min="0" step="0.01" required></div>
                    <div class="field"><label for="stock-expiry">Expiry month *</label><input id="stock-expiry" type="month" name="lines[0][expiry_date]" min="{{ today()->format('Y-m') }}" placeholder="YYYY-MM" required></div>
                    <div class="field"><label for="stock-batch">Batch number</label><input id="stock-batch" type="text" name="lines[0][batch_number]" maxlength="80" placeholder="Optional" autocomplete="off"></div>
                </div>
                <x-select create="suppliers" name="supplier_id" label="Supplier" :options="$suppliers" required placeholder="Select" />
                <div class="field"><label for="stock-invoice">Invoice number</label><input id="stock-invoice" type="text" name="invoice_no" maxlength="60" placeholder="Optional" autocomplete="off"></div>
                <fieldset>
                    <legend>Payment</legend>
                    <label class="check"><input type="radio" name="pay_full" value="1" checked> Already paid</label>
                    <label class="check"><input type="radio" name="pay_full" value="0"> Due: I will pay the supplier later</label>
                </fieldset>
                <p data-stock-summary aria-live="polite"></p>
                <p class="field-error" data-stock-error role="alert" hidden></p>
                <button type="submit" class="button">Add to stock</button>
            </form>
        </x-dialog>
        <script type="application/json" data-add-now>@json($addNow)</script>
        @push('scripts')
            <script src="{{ asset('js/stock-entry.js') }}" defer></script>
        @endpush
    @endif
@endsection
