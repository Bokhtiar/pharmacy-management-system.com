@extends('layouts.app')

@section('title', 'Audit '.$audit->audit_no)

@php($open = $audit->status === \App\Enums\StockAuditStatus::InProgress)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>Area</dt><dd>{{ $audit->rack?->code ?? 'Whole shop' }}</dd></div>
            <div><dt>Status</dt><dd>{{ str($audit->status->value)->replace('_', ' ')->lower()->ucfirst() }}</dd></div>
            <div><dt>Started by</dt><dd>{{ $audit->starter->full_name }}</dd></div>
            <div><dt>Approved by</dt><dd>{{ $audit->approver?->full_name ?? '–' }}</dd></div>
            <div><dt>Differences</dt><dd>{{ $audit->variance_count }} of {{ $audit->items_count }} batches</dd></div>
            <div><dt>Variance value</dt><dd>{{ number_format((float) $audit->items_sum_variance_value, 2, '.', '') }}</dd></div>
        </dl>
        @if ($open)
            <p class="hint">Rows you do not change are treated as matching. Save each page before you leave it.</p>
            <div class="actions">
                <a class="button button-secondary" href="{{ route('stock-audits.show', [$audit, 'variance' => request('variance') ? null : 1]) }}">{{ request('variance') ? 'Show all rows' : 'Review differences' }}</a>
                @can('stock.audit_approve')
                    <form method="POST" action="{{ route('stock-audits.approve', $audit) }}" data-confirm="Correct the stock of {{ $audit->variance_count }} batches? This cannot be undone.">@csrf @method('PATCH')<button type="submit" class="button">Approve and correct stock</button></form>
                @endcan
                <form method="POST" action="{{ route('stock-audits.cancel', $audit) }}" data-confirm="Cancel this audit?">@csrf @method('PATCH')<button type="submit" class="button button-danger">Cancel audit</button></form>
            </div>
        @endif
    </div>
    <form method="POST" action="{{ route('stock-audits.update', $audit) }}">
        @csrf
        @method('PUT')
        <div class="card table-wrap">
            <table>
                <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col">Expiry</th><th scope="col" class="number">System</th><th scope="col">Counted</th><th scope="col" class="number">Difference</th><th scope="col" class="number">Value</th></tr></thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>{{ $item->medicine->label() }}</td><td>{{ $item->batch->batch_number }}</td><td>{{ $item->batch->expiry_date->format('d M Y') }}</td>
                            <td class="number">{{ $item->system_qty_base }} {{ $item->medicine->base_unit_name }}</td>
                            <td>@if ($open)<input type="number" name="counts[{{ $item->id }}]" value="{{ old("counts.{$item->id}", $item->physical_qty_base) }}" min="0" required aria-label="Counted {{ $item->medicine->label() }}, batch {{ $item->batch->batch_number }}">@else{{ $item->physical_qty_base }}@endif</td>
                            <td class="number"><span @class(['badge badge-danger' => $item->variance_base < 0, 'badge badge-warn' => $item->variance_base > 0])>{{ $item->variance_base > 0 ? '+' : '' }}{{ $item->variance_base }}</span></td>
                            <td class="number">{{ $item->variance_value }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7">No rows to show.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($open && $items->isNotEmpty())<p><button type="submit" class="button">Save counts</button></p>@endif
    </form>
    {{ $items->links() }}
@endsection
