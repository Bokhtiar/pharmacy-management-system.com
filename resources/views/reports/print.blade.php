@extends('layouts.print')

@section('title', $fileName)
@section('body-class', 'a4')
@section('page-style', '@page { size: A4; margin: 15mm; }')

@section('content')
    <header>
        <div><h1>{{ $shop->pharmacy_name }}</h1><p>{{ $shop->address }}</p><p>Phone: {{ $shop->phone }}</p></div>
        <div>
            <h1>{{ $type->label() }}</h1>
            <p>@if ($type->hasDateRange()){{ $filters['from']->format('d M Y') }} – {{ $filters['to']->format('d M Y') }}@else{{ now()->format('d M Y, h:i A') }}@endif</p>
            <p>Amounts in {{ $shop->currency_symbol }}</p>
        </div>
    </header>
    <dl class="totals">@foreach ($report->summary as $label => $value)<dt>{{ $label }}</dt><dd><strong>{{ $value }}</strong></dd>@endforeach</dl>
    @include('reports.table', ['rows' => $report->rows])
@endsection
