@extends('layouts.app')

@section('title', $type->label())

@php($query = request()->only(['from', 'to', 'group', 'cashier_id', 'payment_method', 'days']))

@section('content')
    <div class="toolbar">
        <a href="{{ route('reports.index') }}">All reports</a>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('reports.print', [$type, ...$query]) }}" target="_blank" rel="noopener">Export PDF</a>
            <a class="button button-secondary" href="{{ route('reports.export', [$type, 'format' => 'xlsx', ...$query]) }}">Export Excel</a>
            <a class="button button-secondary" href="{{ route('reports.export', [$type, 'format' => 'csv', ...$query]) }}">Export CSV</a>
        </div>
    </div>

    @if ($type->hasDateRange() || $type === \App\Enums\ReportType::DeadStock)
        <form method="GET" class="card inline-form">
            @if ($type->hasDateRange())
                <x-field name="from" label="From" type="date" :value="$filters['from']->format('Y-m-d')" />
                <x-field name="to" label="To" type="date" :value="$filters['to']->format('Y-m-d')" />
            @else
                <x-field name="days" label="Not sold in the last (days)" type="number" :value="$filters['days']" min="1" max="3650" />
            @endif
            @if ($type === \App\Enums\ReportType::Sales)
                <x-select name="group" label="Show by" :options="['invoice' => 'Invoice', 'date' => 'Date', 'cashier' => 'Cashier', 'payment_method' => 'Payment method']" :value="$filters['group']" />
                <x-select name="cashier_id" label="Cashier" :options="$cashiers" :value="$filters['cashier_id']" placeholder="All" />
                <x-select name="payment_method" label="Paid by" :options="\App\Enums\PaymentMethod::options(\App\Enums\PaymentMethod::forCustomers())" :value="$filters['payment_method']" placeholder="All" />
            @endif
            <button type="submit" class="button">Show</button>
        </form>
    @endif

    <div class="tiles">
        @foreach ($report->summary as $label => $value)
            <div class="card tile"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>
        @endforeach
    </div>

    <div class="card table-wrap">@include('reports.table', ['rows' => array_slice($report->rows, 0, $limit)])</div>
    @if (count($report->rows) > $limit)
        <p class="muted">The first {{ $limit }} of {{ count($report->rows) }} rows are shown. Exports contain all rows.</p>
    @endif
@endsection
