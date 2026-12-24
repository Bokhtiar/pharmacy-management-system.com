@extends('layouts.app')

@section('title', 'Sales')

@section('content')
    <form method="GET" class="card inline-form" role="search">
        <x-field name="q" label="Search" type="search" :value="request('q')" placeholder="Invoice, customer or phone" maxlength="100" />
        <x-field name="date" label="Date" type="date" :value="request('date')" />
        <x-select name="status" label="Status" :options="collect(\App\Enums\SaleStatus::cases())->reject(fn ($status) => $status === \App\Enums\SaleStatus::Hold)->mapWithKeys(fn ($status) => [$status->value => $status->label()])" :value="request('status')" placeholder="All" />
        <button type="submit" class="button">Filter</button>
    </form>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Invoice</th><th scope="col">Date</th><th scope="col">Customer</th><th scope="col">Cashier</th><th scope="col" class="number">Total</th><th scope="col" class="number">Due</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_no }}</a></td>
                        <td>{{ $sale->sold_at->format('d M Y, h:i A') }}</td>
                        <td>{{ $sale->customer?->full_name ?? 'Walk-in' }}</td><td>{{ $sale->cashier->full_name }}</td>
                        <td class="number">{{ $sale->grand_total }}</td><td class="number">{{ $sale->due_amount }}</td>
                        <td><span @class(['badge', 'badge-off' => $sale->status !== \App\Enums\SaleStatus::Completed])>{{ $sale->status->label() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No sales found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $sales->links() }}
@endsection
