@extends('layouts.app')

@section('title', 'Return to '.$supplier->name)

@section('content')
    <form method="POST" action="{{ route('purchase-returns.store') }}">
        @csrf
        <input type="hidden" name="supplier_id" value="{{ $supplier->id }}">
        @if ($purchase)
            <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">
            <p>Invoice {{ $purchase->invoice_no }}</p>
        @endif
        <div class="card table-wrap">
            <table>
                <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col">Expiry</th><th scope="col" class="number">In stock</th><th scope="col" class="number">Cost / base unit</th><th scope="col">Return (base units)</th></tr></thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td>{{ $batch->medicine->label() }}</td><td>{{ $batch->batch_number }}</td>
                            <td>{{ $batch->expiry_date->format('d M Y') }} @if ($batch->isExpired())<span class="badge badge-danger">Expired</span>@endif</td>
                            <td class="number">{{ $batch->qty_available }} {{ $batch->medicine->base_unit_name }}</td><td class="number">{{ $batch->purchase_price_base }}</td>
                            <td><input type="number" name="quantities[{{ $batch->id }}]" value="{{ old("quantities.{$batch->id}") }}" min="0" max="{{ $batch->qty_available }}" aria-label="Quantity of {{ $batch->medicine->label() }}, batch {{ $batch->batch_number }}"></td>
                        </tr>
                    @empty
                        <tr><td colspan="6">There is no stock from this supplier to return.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card form">
            <x-field name="reason" label="Reason" type="textarea" required maxlength="1000" />
            <button type="submit" class="button">Record return</button>
        </div>
    </form>
@endsection
