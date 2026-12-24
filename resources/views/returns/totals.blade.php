<dl class="totals">
    <dt>Return credit</dt><dd>{{ $return->total_return_value }}</dd>
    @if ($return->exchangeSale)
        <dt>New medicines</dt><dd>{{ $return->exchangeSale->grand_total }}</dd>
        @foreach ($return->exchangeSale->payments->where('payment_method', '!=', \App\Enums\PaymentMethod::ExchangeCredit) as $payment)
            <dt>Paid by {{ $payment->payment_method->label() }}</dt><dd>{{ $payment->amount }}</dd>
        @endforeach
        @if ($return->exchangeSale->due_amount > 0)<dt>Due</dt><dd>{{ $return->exchangeSale->due_amount }}</dd>@endif
        <dt>Cash back</dt><dd><strong>{{ $return->cash_refunded }}</strong></dd>
    @else
        <dt>Refunded by {{ $return->refund_method->label() }}</dt><dd><strong>{{ $return->total_return_value }}</strong></dd>
    @endif
</dl>
