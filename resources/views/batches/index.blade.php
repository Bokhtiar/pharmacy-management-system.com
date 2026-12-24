@extends('layouts.app')

@section('title', 'Stock')

@section('content')
    @include('stock.tabs')

    <form method="GET" class="card inline-form" role="search">
        <x-field name="q" label="Search" type="search" :value="request('q')" placeholder="Medicine or batch number" maxlength="100" />
        <x-select name="state" label="Show" :options="\App\Http\Controllers\BatchController::STATES" :value="request('state')" placeholder="All batches" />
        <button type="submit" class="button">Filter</button>
    </form>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Medicine</th><th scope="col">Batch</th><th scope="col">Rack</th><th scope="col">Expiry</th><th scope="col" class="number">In stock</th><th scope="col" class="number">MRP / base unit</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($batches as $batch)
                    <tr>
                        <td>{{ $batch->medicine->label() }}</td>
                        <td><a href="{{ route('batches.show', $batch) }}">{{ $batch->batch_number }}</a></td>
                        <td>{{ $batch->medicine->rack?->code }}</td>
                        <td>{{ $batch->expiry_date->format('d M Y') }}</td>
                        <td class="number">{{ $batch->qty_available }} {{ $batch->medicine->base_unit_name }}</td>
                        <td class="number">{{ $batch->mrp_base }}</td>
                        <td><x-batch-status :batch="$batch" /></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No batches found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $batches->links() }}
@endsection
