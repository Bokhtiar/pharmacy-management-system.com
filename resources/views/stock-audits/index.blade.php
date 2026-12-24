@extends('layouts.app')

@section('title', 'Stock audits')

@section('content')
    <form method="POST" action="{{ route('stock-audits.store') }}" class="card inline-form">
        @csrf
        <x-select name="rack_id" label="Count" :options="$racks" placeholder="The whole shop" />
        <x-field name="notes" label="Notes" maxlength="1000" />
        <button type="submit" class="button">Start audit</button>
    </form>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Number</th><th scope="col">Area</th><th scope="col">Started</th><th scope="col">By</th><th scope="col">Batches</th><th scope="col" class="number">Variance value</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($audits as $audit)
                    <tr><td><a href="{{ route('stock-audits.show', $audit) }}">{{ $audit->audit_no }}</a></td><td>{{ $audit->rack?->code ?? 'Whole shop' }}</td><td>{{ $audit->started_at->format('d M Y, h:i A') }}</td><td>{{ $audit->starter->full_name }}</td><td>{{ $audit->items_count }}</td><td class="number">{{ number_format((float) $audit->items_sum_variance_value, 2, '.', '') }}</td><td><span class="badge">{{ str($audit->status->value)->replace('_', ' ')->lower()->ucfirst() }}</span></td></tr>
                @empty
                    <tr><td colspan="7">No audits yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $audits->links() }}
@endsection
