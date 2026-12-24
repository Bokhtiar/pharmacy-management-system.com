@extends('layouts.app')

@section('title', 'Cash shifts')

@section('content')
    @if ($current)
        <div class="card">
            <p>Your shift has been open since {{ $current->opened_at->format('d M Y, h:i A') }} with {{ $current->opening_cash }} opening cash.</p>
            <a class="button" href="{{ route('shifts.show', $current) }}">View or close shift</a>
        </div>
    @else
        @can('pos.create')
            <form method="POST" action="{{ route('shifts.store') }}" class="card inline-form">
                @csrf
                <x-field name="opening_cash" label="Opening cash" type="number" required min="0" step="0.01" />
                <x-field name="notes" label="Notes" maxlength="1000" />
                <button type="submit" class="button">Open shift</button>
            </form>
        @endcan
    @endif

    <h2>Shift history</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Cashier</th><th scope="col">Opened</th><th scope="col">Closed</th><th scope="col" class="number">Opening</th><th scope="col" class="number">Expected</th><th scope="col" class="number">Actual</th><th scope="col" class="number">Variance</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($shifts as $shift)
                    <tr>
                        <td><a href="{{ route('shifts.show', $shift) }}">{{ $shift->opener->full_name }}</a></td>
                        <td>{{ $shift->opened_at->format('d M Y, h:i A') }}</td><td>{{ $shift->closed_at?->format('d M Y, h:i A') }}</td>
                        <td class="number">{{ $shift->opening_cash }}</td><td class="number">{{ $shift->expected_cash }}</td><td class="number">{{ $shift->actual_cash }}</td>
                        <td class="number"><span @class(['badge badge-danger' => $shift->variance < 0])>{{ $shift->variance }}</span></td>
                        <td><span @class(['badge', 'badge-off' => $shift->closed_at])>{{ ucfirst(strtolower($shift->status->value)) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="8">No shifts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $shifts->links() }}
@endsection
