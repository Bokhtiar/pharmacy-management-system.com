@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="actions quick-actions">
        @can('pos.create')<a class="button" href="{{ route('pos') }}">New sale</a>@endcan
        @can('purchase.create')<a class="button button-secondary" href="{{ route('purchases.create') }}">Receive stock</a>@endcan
        @can('catalog.manage')<a class="button button-secondary" href="{{ route('medicines.create') }}">Add medicine</a>@endcan
        @can('pos.create')<a class="button button-secondary" href="{{ route('customers.create') }}">Add customer</a>@endcan
        @can('expense.manage')<a class="button button-secondary" href="{{ route('expenses.create') }}">Add expense</a>@endcan
    </div>

    @if ($today === null)
        <div class="card">
            <p>Welcome, {{ auth()->user()->full_name }}.</p>
            <p class="muted">You are logged in as {{ auth()->user()->role->name }}.</p>
        </div>
    @else
        <h2 class="section-label">Today</h2>
        <div class="tiles">
            <div class="card tile"><span>Net sales</span><strong>{{ $today['profit']['net_sales'] }}</strong><small>{{ $today['invoices'] }} invoices</small></div>
            @can('report.profit')
                <div class="card tile"><span>Gross profit</span><strong>{{ $today['profit']['gross_profit'] }}</strong></div>
                <div class="card tile"><span>Net profit</span><strong>{{ $today['profit']['net_profit'] }}</strong><small>After expenses and wastage</small></div>
            @endcan
            <div class="card tile"><span>Received in cash</span><strong>{{ $today['cash'] }}</strong></div>
            <div class="card tile"><span>Received digitally</span><strong>{{ $today['digital'] }}</strong><small>Card, mobile and bank</small></div>
        </div>

        @include('dashboard-trend')

        <div class="dashboard-lists">
            <section class="card">
                <h2>Low stock ({{ $stock['low_count'] }})</h2>
                <table>
                    <tbody>
                        @forelse ($stock['low'] as $medicine)
                            <tr><td>{{ $medicine->label() }}</td><td class="number">{{ (int) $medicine->stock_base }} {{ $medicine->base_unit_name }}</td></tr>
                        @empty
                            <tr><td>All medicines are above their reorder level.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @can('purchase.create')@if ($stock['low_count'])<a href="{{ route('purchase-orders.index') }}">Order low stock</a>@endif @endcan
            </section>
            <section class="card">
                <h2>Expiry</h2>
                <p>
                    <span @class(['badge', 'badge-danger' => $stock['expired_count']])>{{ $stock['expired_count'] }} expired batches</span>
                    <span @class(['badge', 'badge-warn' => $stock['near_count']])>{{ $stock['near_count'] }} expiring soon</span>
                </p>
                <table>
                    <tbody>
                        @foreach ($stock['near'] as $batch)
                            <tr><td>{{ $batch->medicine->label() }}<br><span class="muted">Batch {{ $batch->batch_number }}</span></td><td class="number">{{ $batch->expiry_date->format('d M Y') }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                @can('stock.adjust')<a href="{{ route('expiry.index') }}">Expiry management</a>@endcan
            </section>
        </div>
    @endif
@endsection
