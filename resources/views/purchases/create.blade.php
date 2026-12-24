@extends('layouts.app')

@section('title', $order ? 'Receive '.$order->po_number : 'Receive stock')

@section('content')
    <form method="POST" action="{{ route('purchases.store') }}" data-purchase-form>
        @csrf
        <div class="card grid">
            @if ($order)
                <input type="hidden" name="purchase_order_id" value="{{ $order->id }}">
                <input type="hidden" name="supplier_id" value="{{ $order->supplier_id }}">
                <div class="field"><strong>Supplier</strong><p>{{ $suppliers[$order->supplier_id] ?? $order->supplier->name }}</p></div>
            @else
                <x-select create="suppliers" name="supplier_id" label="Supplier" :options="$suppliers" :value="$supplierId" required placeholder="Select" />
            @endif
            <x-field name="invoice_no" label="Supplier invoice number" maxlength="60" hint="Leave empty if there is no invoice." />
            <x-field name="purchase_date" label="Invoice date" type="date" :value="today()->format('Y-m-d')" required :max="today()->format('Y-m-d')" />
        </div>

        <x-line-items :lines="$lines" mode="purchase">
            <th scope="col">Qty</th><th scope="col">Buying price</th><th scope="col">MRP</th><th scope="col">Expiry month</th><th scope="col">Batch</th><th scope="col">More</th><th scope="col" class="number">Total</th>
            <x-slot:row>
                <td><input type="number" data-field="qty_in_unit" min="1" value="1" required aria-label="Quantity"></td>
                <td><input type="number" data-field="purchase_price_per_unit" min="0" step="0.01" required aria-label="Buying price per unit"></td>
                <td><input type="number" data-field="mrp_per_unit" min="0" step="0.01" required aria-label="MRP per unit"></td>
                <td><input type="month" data-field="expiry_date" min="{{ today()->format('Y-m') }}" placeholder="YYYY-MM" required aria-label="Expiry month"></td>
                <td><input type="text" data-field="batch_number" maxlength="80" placeholder="Optional" aria-label="Batch number"></td>
                <td>
                    <details class="line-more">
                        <summary>More</summary>
                        <label>Bonus (base units)<input type="number" data-field="bonus_qty_base" min="0" value="0"></label>
                        <label>Discount<input type="number" data-field="discount_amount" min="0" step="0.01" value="0"></label>
                        <label>VAT<input type="number" data-field="tax_amount" min="0" step="0.01" value="0"></label>
                        <label>Made on<input type="date" data-field="mfg_date" max="{{ today()->format('Y-m-d') }}"></label>
                    </details>
                </td>
                <td class="number" data-line-total></td>
            </x-slot:row>
        </x-line-items>

        <div class="card">
            <div class="grid">
                <x-field name="discount_amount" label="Invoice discount" type="number" value="0" min="0" step="0.01" />
                <x-field name="tax_amount" label="Invoice VAT" type="number" value="0" min="0" step="0.01" />
                <x-field name="paid_amount" label="Paid now" type="number" value="0" min="0" step="0.01" />
                <x-select name="payment_method" label="Payment method" :options="\App\Enums\PaymentMethod::options(\App\Enums\PaymentMethod::forSuppliers())" required />
                <x-checkbox name="pay_full" label="Paid in full" />
                <x-checkbox name="from_drawer" label="Cash is taken from my cash drawer" />
                <x-field name="transaction_ref" label="Transaction or cheque number" maxlength="100" />
                <x-field name="notes" label="Notes" maxlength="1000" />
            </div>
            <dl class="totals" aria-live="polite">
                <dt>Subtotal</dt><dd data-subtotal>0.00</dd>
                <dt>Total</dt><dd data-grand-total>0.00</dd>
                <dt>Due</dt><dd data-due>0.00</dd>
            </dl>
            <button type="submit" class="button">Receive into stock</button>
            <a class="button button-secondary" href="{{ route('purchases.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/purchase-form.js') }}" defer></script>
@endpush
