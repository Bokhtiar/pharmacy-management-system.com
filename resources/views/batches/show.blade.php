@extends('layouts.app')

@section('title', $batch->medicine->label().' – batch '.$batch->batch_number)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>In stock</dt><dd>{{ $batch->qty_available }} {{ $batch->medicine->base_unit_name }}</dd></div>
            <div><dt>Status</dt><dd><x-batch-status :batch="$batch" /></dd></div>
            <div><dt>Manufactured</dt><dd>{{ $batch->mfg_date?->format('d M Y') ?? '–' }}</dd></div>
            <div><dt>Expiry</dt><dd>{{ $batch->expiry_date->format('d M Y') }}</dd></div>
            <div><dt>Cost / base unit</dt><dd>{{ $batch->purchase_price_base }}</dd></div>
            <div><dt>MRP / base unit</dt><dd>{{ $batch->mrp_base }}</dd></div>
        </dl>
    </div>
    <h2>Stock movements</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">Movement</th><th scope="col">Reference</th><th scope="col" class="number">Change</th><th scope="col" class="number">Balance</th><th scope="col">By</th></tr></thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td>{{ $movement->created_at->format('d M Y, h:i A') }}</td>
                        <td>{{ str($movement->movement_type->value)->replace('_', ' ')->lower()->ucfirst() }}</td>
                        <td>{{ str($movement->reference_type)->replace('_', ' ')->ucfirst() }} #{{ $movement->reference_id }}</td>
                        <td class="number">{{ $movement->qty_delta_base > 0 ? '+' : '' }}{{ $movement->qty_delta_base }}</td>
                        <td class="number">{{ $movement->qty_after_base }}</td>
                        <td>{{ $movement->creator->full_name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">No movements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $movements->links() }}
@endsection
