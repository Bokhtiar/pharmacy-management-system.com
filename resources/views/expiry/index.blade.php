@extends('layouts.app')

@section('title', 'Expiry management')

@section('content')
    <div class="toolbar">
        <nav class="tabs" aria-label="Expiry period">
            @foreach (\App\Http\Controllers\Stock\ExpiryController::TABS as $key => $label)
                <a href="{{ route('expiry.index', ['tab' => $key]) }}" @if ((string) $key === $tab) aria-current="page" @endif>{{ $label }} ({{ $counts[$key] }})</a>
            @endforeach
        </nav>
        <div class="actions">
            <form method="POST" action="{{ route('expiry.check') }}">@csrf<button type="submit" class="button button-secondary">Check now</button></form>
            @if ($tab === 'expired' && $batches->total() > 0)
                <form method="POST" action="{{ route('expiry.write-off') }}" data-confirm="Write off all {{ $batches->total() }} expired batches?">@csrf<button type="submit" class="button button-danger">Write off all expired</button></form>
            @endif
        </div>
    </div>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col">Rack</th><th scope="col">Expiry</th><th scope="col" class="number">In stock</th><th scope="col" class="number">Cost value</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($batches as $batch)
                    <tr>
                        <td>{{ $batch->medicine->label() }}</td>
                        <td><a href="{{ route('batches.show', $batch) }}">{{ $batch->batch_number }}</a></td>
                        <td>{{ $batch->medicine->rack?->code }}</td>
                        <td>{{ $batch->expiry_date->format('d M Y') }}</td>
                        <td class="number">{{ $batch->qty_available }} {{ $batch->medicine->base_unit_name }}</td>
                        <td class="number">{{ \App\Support\Money::fromCents(\App\Support\Money::divide($batch->qty_available * \App\Support\Money::units4($batch->purchase_price_base), 100)) }}</td>
                        <td>
                            <div class="actions">
                                @if ($tab === 'expired')
                                    <form method="POST" action="{{ route('expiry.write-off') }}" data-confirm="Write off batch {{ $batch->batch_number }}?">@csrf<input type="hidden" name="batch_id" value="{{ $batch->id }}"><button type="submit" class="button button-danger">Write off</button></form>
                                @endif
                                @can('purchase.create')
                                    @isset($suppliers[$batch->id])
                                        <a class="button button-secondary" href="{{ route('purchase-returns.create', ['supplier_id' => $suppliers[$batch->id], 'batch_id' => $batch->id]) }}">Return to supplier</a>
                                    @endisset
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No batches here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $batches->links() }}
@endsection
