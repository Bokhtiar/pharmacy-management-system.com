@extends('layouts.app')

@section('title', $sale ? 'Return / exchange '.$sale->invoice_no : 'Return without invoice')

@php($mode = old('mode', 'refund'))

@section('content')
    @unless ($hasShift)
        <p class="alert alert-error">Open a cash shift first. <a href="{{ route('shifts.index') }}">Cash shifts</a></p>
    @endunless

    <form method="POST" action="{{ $sale ? route('sales.return.store', $sale) : route('returns.no-invoice.store') }}" data-return-form data-quote-url="{{ route('pos.quote') }}" data-batches-url="{{ route('returns.batches') }}">
        @csrf
        <input type="hidden" name="request_id" value="{{ $requestId }}">

        <h2>Returned medicines</h2>
        <div class="card">
            @unless ($sale)
                <div class="field picker">
                    <label for="batch-search">Find by medicine or batch number</label>
                    <input id="batch-search" type="search" autocomplete="off" maxlength="100">
                    <ul class="picker-results" data-batch-results hidden></ul>
                </div>
            @endunless
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th>@if ($sale)<th scope="col" class="number">Sold</th><th scope="col" class="number">Returned</th>@else<th scope="col">Refund / base unit</th>@endif<th scope="col">Return (base units)</th><th scope="col">Restock?</th><th scope="col" class="number">Value</th></tr></thead>
                    <tbody data-return-items>
                        @foreach ($returnable as $id => $line)
                            @php($item = $line['item'])
                            <tr data-net="{{ $line['net'] }}" data-sold="{{ $item->qty_base }}" data-returned="{{ $line['returned'] }}">
                                <td>{{ $item->medicine->label() }}</td>
                                <td>{{ $item->batch->batch_number }} @unless ($item->batch->canRestock())<span class="badge badge-danger">Expired</span>@endunless</td>
                                <td class="number">{{ $item->qty_base }}</td><td class="number">{{ $line['returned'] }}</td>
                                <td><input type="number" name="items[{{ $id }}][qty]" value="{{ old("items.{$id}.qty", 0) }}" min="0" max="{{ $line['remaining'] }}" @disabled($line['remaining'] === 0) data-qty aria-label="Return quantity of {{ $item->medicine->label() }}"></td>
                                <td>
                                    <input type="hidden" name="items[{{ $id }}][restock]" value="0">
                                    <input type="checkbox" name="items[{{ $id }}][restock]" value="1" @checked($item->batch->canRestock() && old("items.{$id}.restock", 1)) @disabled(! $item->batch->canRestock()) aria-label="Put {{ $item->medicine->label() }} back in stock">
                                </td>
                                <td class="number" data-value>0.00</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @unless ($sale)<script type="application/json" data-old-batches>@json($oldBatches)</script>@endunless
        </div>

        <fieldset class="card">
            <legend>What does the customer want?</legend>
            <label class="check"><input type="radio" name="mode" value="refund" @checked($mode === 'refund')> Refund</label>
            <label class="check"><input type="radio" name="mode" value="exchange" @checked($mode === 'exchange')> Exchange for other medicine</label>
        </fieldset>

        <div data-mode-panel="exchange" hidden>
            <x-line-items :lines="$lines" mode="sale">
                <th scope="col">Quantity</th><th scope="col">Discount</th>
                <x-slot:row>
                    <td><input type="number" data-field="qty" min="1" value="1" required aria-label="Quantity"></td>
                    <td><input type="number" data-field="discount_amount" min="0" step="0.01" value="0" aria-label="Discount"></td>
                </x-slot:row>
            </x-line-items>
            <p class="alert alert-error" data-quote-error role="alert" hidden></p>
            <input type="hidden" name="expected_total" value="{{ old('expected_total') }}">
        </div>

        <div class="card">
            <div class="grid">
                @if (! $sale || $sale->customer_id === null)
                    <x-select name="customer_id" label="Customer" :options="$customers" placeholder="Walk-in" />
                @endif
                <div data-mode-panel="refund">
                    <x-select name="refund_method" label="Refund by" :options="collect(\App\Enums\RefundMethod::refunds())->mapWithKeys(fn ($method) => [$method->value => $method->label()])" :value="$sale?->due_amount > 0 ? 'CUSTOMER_CREDIT' : 'CASH'" />
                    @if ($sale?->due_amount > 0)<p class="hint">This invoice was sold with {{ $sale->due_amount }} due. {{ $sale->customer->full_name }} owes {{ $sale->customer->current_due }} now.</p>@endif
                </div>
                <div data-mode-panel="exchange" hidden>
                    <x-select name="payments[0][payment_method]" label="Extra paid by" :options="\App\Enums\PaymentMethod::options(\App\Enums\PaymentMethod::forCustomers())" />
                </div>
                <div class="field" data-mode-panel="exchange" hidden>
                    <label for="extra-paid">Extra paid now</label>
                    <input id="extra-paid" type="number" name="payments[0][amount]" min="0" step="0.01" value="{{ old('payments.0.amount', 0) }}">
                </div>
                <x-field name="reason" label="Reason" maxlength="1000" :required="$sale === null" />
            </div>

            @if ($needsApproval ?? false)
                <fieldset>
                    <legend>Manager approval</legend>
                    <div class="grid">
                        <x-field name="approver_email" label="Manager email" type="email" required autocomplete="off" />
                        <x-field name="approver_password" label="Manager password" type="password" required autocomplete="off" />
                    </div>
                </fieldset>
            @endif

            <dl class="totals" aria-live="polite">
                <dt>Return credit</dt><dd data-credit>0.00</dd>
                <dt data-mode-panel="exchange" hidden>New medicines</dt><dd data-mode-panel="exchange" data-new-total hidden>0.00</dd>
                <dt class="grand" data-net-label>Refund to customer</dt><dd class="grand" data-net-amount>0.00</dd>
            </dl>
            <button type="submit" class="button" @disabled(! $hasShift)>Complete</button>
            <a class="button button-secondary" href="{{ $sale ? route('sales.show', $sale) : route('returns.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/return-form.js') }}" defer></script>
@endpush
