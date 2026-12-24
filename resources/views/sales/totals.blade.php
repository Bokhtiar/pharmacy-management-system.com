<dl class="totals">
    <dt>Subtotal</dt><dd>{{ $sale->subtotal }}</dd>
    <dt>Discount</dt><dd>{{ \App\Support\Money::fromCents(\App\Support\Money::cents($sale->item_discount_total) + \App\Support\Money::cents($sale->invoice_discount)) }}</dd>
    <dt>VAT</dt><dd>{{ $sale->tax_total }}</dd>
    <dt>Total</dt><dd><strong>{{ $sale->grand_total }}</strong></dd>
    @foreach ($sale->payments as $payment)
        <dt>{{ $payment->payment_method->label() }} {{ $payment->transaction_ref }}</dt><dd>{{ $payment->amount }}</dd>
    @endforeach
    @if ($sale->change_amount > 0)<dt>Change</dt><dd>{{ $sale->change_amount }}</dd>@endif
    @if ($sale->due_amount > 0)<dt>Due</dt><dd>{{ $sale->due_amount }}</dd>@endif
</dl>
