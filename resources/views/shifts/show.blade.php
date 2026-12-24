@extends('layouts.app')

@section('title', 'Shift of '.$shift->opener->full_name)

@section('content')
    <div class="card form">
        <p class="muted">{{ $shift->opened_at->format('d M Y, h:i A') }} – {{ $shift->closed_at?->format('d M Y, h:i A') ?? 'open' }}</p>
        <dl class="totals">
            @foreach ($summary as $label => $cents)
                <dt>{{ $label }}</dt><dd>{{ \App\Support\Money::fromCents($cents) }}</dd>
            @endforeach
            <dt>Expected cash</dt><dd><strong>{{ $shift->expected_cash ?? \App\Support\Money::fromCents(array_sum($summary)) }}</strong></dd>
            @if ($shift->closed_at)
                <dt>Counted cash</dt><dd>{{ $shift->actual_cash }}</dd>
                <dt>Variance</dt><dd>{{ $shift->variance }}</dd>
            @endif
        </dl>
        @if ($shift->closer)<p class="muted">Closed by {{ $shift->closer->full_name }}</p>@endif
        @if ($shift->notes)<p>{{ $shift->notes }}</p>@endif
    </div>

    @if (! $shift->closed_at)
        @can('close', $shift)
            <form method="POST" action="{{ route('shifts.close', $shift) }}" class="card form" data-confirm="Close this shift? It cannot be opened again.">
                @csrf
                @method('PATCH')
                <x-field name="actual_cash" label="Cash counted in the drawer" type="number" required min="0" step="0.01" />
                <x-field name="notes" label="Notes" maxlength="1000" />
                <button type="submit" class="button">Close shift</button>
            </form>
        @endcan
    @endif
@endsection
