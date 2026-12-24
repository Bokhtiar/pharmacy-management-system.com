@extends('layouts.app')

@section('title', 'Stock adjustments')

@section('content')
    <p class="muted">To record damaged or lost stock, open the batch in <a href="{{ route('batches.index') }}">Stock</a> and choose "Adjust stock".</p>
    <nav class="tabs" aria-label="Filter by reason">
        <a href="{{ route('adjustments.index') }}" @if (! request('reason')) aria-current="page" @endif>All</a>
        @foreach (\App\Enums\AdjustmentReason::cases() as $reason)
            <a href="{{ route('adjustments.index', ['reason' => $reason->value]) }}" @if (request('reason') === $reason->value) aria-current="page" @endif>{{ $reason->label() }}</a>
        @endforeach
    </nav>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col">Reason</th><th scope="col" class="number">Change</th><th scope="col" class="number">Loss</th><th scope="col">Notes</th><th scope="col">By</th></tr></thead>
            <tbody>
                @forelse ($adjustments as $adjustment)
                    <tr><td>{{ $adjustment->created_at->format('d M Y, h:i A') }}</td><td>{{ $adjustment->medicine->label() }}</td><td><a href="{{ route('batches.show', $adjustment->batch) }}">{{ $adjustment->batch->batch_number }}</a></td><td>{{ $adjustment->reason_type->label() }}</td><td class="number">{{ $adjustment->qty_delta_base }}</td><td class="number">{{ $adjustment->loss_value }}</td><td>{{ $adjustment->notes }}</td><td>{{ $adjustment->creator->full_name }}</td></tr>
                @empty
                    <tr><td colspan="8">No adjustments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $adjustments->links() }}
@endsection
