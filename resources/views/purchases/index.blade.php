@extends('layouts.app')

@section('title', 'Purchases')

@section('content')
    <div class="toolbar">
        <span class="muted">{{ $purchases->total() }} invoices</span>
        <a class="button" href="{{ route('purchases.create') }}">Receive stock</a>
    </div>
    <form method="GET" class="card inline-form" role="search">
        <x-field name="q" label="Invoice number" type="search" :value="request('q')" maxlength="60" />
        <x-select name="supplier_id" label="Supplier" :options="$suppliers" :value="request('supplier_id')" placeholder="All" />
        <button type="submit" class="button">Filter</button>
    </form>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Invoice</th><th scope="col">Supplier</th><th scope="col">Date</th><th scope="col" class="number">Total</th><th scope="col" class="number">Paid</th><th scope="col" class="number">Due</th></tr></thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr>
                        <td><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->invoice_no }}</a></td>
                        <td>{{ $purchase->supplier->name }}</td>
                        <td>{{ $purchase->purchase_date->format('d M Y') }}</td>
                        <td class="number">{{ $purchase->grand_total }}</td><td class="number">{{ $purchase->paid_amount }}</td><td class="number">{{ $purchase->due_amount }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No purchases found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $purchases->links() }}
@endsection
