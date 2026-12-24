@extends('layouts.app')

@section('title', 'Stock adjustments')

@section('content')
    <div class="toolbar">
        <p class="muted">Take damaged, lost or expired medicine out of stock. The cost is recorded as a loss in the profit report.</p>
        <button type="button" class="button" data-remove-stock>Remove stock</button>
    </div>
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

    <x-dialog id="remove-stock-dialog" title="Remove stock">
        <div data-batch-step>
            <div class="field">
                <label for="batch-search">1. Which medicine?</label>
                <input id="batch-search" type="search" autocomplete="off" maxlength="100" placeholder="Brand, generic, barcode or batch number">
            </div>
            <div class="batch-results" data-batch-results data-url="{{ route('adjustments.batches') }}" aria-live="polite"></div>
        </div>
        <form method="POST" action="{{ route('adjustments.store') }}" data-remove-form hidden>
            @csrf
            <input type="hidden" name="batch_id">
            <input type="hidden" name="quantity">
            <div class="toolbar chosen-batch">
                <p><strong data-chosen-medicine></strong><br><span class="muted" data-chosen-batch></span></p>
                <button type="button" class="button button-secondary" data-change-batch>Change</button>
            </div>
            <div class="grid">
                <div class="field"><label for="remove-qty">2. How many? *</label><input id="remove-qty" type="number" min="1" step="1" required></div>
                <div class="field"><label for="remove-unit">Unit *</label><select id="remove-unit" required></select></div>
            </div>
            <div class="field">
                <label for="remove-reason">3. Why? *</label>
                <select id="remove-reason" name="reason_type" required>
                    @foreach (\App\Enums\AdjustmentReason::cases() as $reason)<option value="{{ $reason->value }}">{{ $reason->label() }}</option>@endforeach
                </select>
            </div>
            <div class="field"><label for="remove-notes">Notes <span data-notes-required hidden>*</span></label><input id="remove-notes" name="notes" type="text" maxlength="1000" placeholder="Optional"></div>
            <p data-remove-summary aria-live="polite"></p>
            <p class="alert alert-error" role="alert" data-remove-error hidden></p>
            <button type="submit" class="button">Remove from stock</button>
        </form>
        <p class="hint">Too little stock in the system? @can('purchase.create')Use <a href="{{ route('stock.index') }}">+ Add stock</a> for new medicine, or @endcan do a <a href="{{ route('stock-audits.index') }}">stock audit</a> to correct the count.</p>
    </x-dialog>
@endsection

@push('scripts')
    <script src="{{ asset('js/remove-stock.js') }}" defer></script>
@endpush
