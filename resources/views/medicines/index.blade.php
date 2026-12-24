@extends('layouts.app')

@section('title', 'Medicines')

@section('content')
    <div class="toolbar">
        <span class="muted">{{ $medicines->total() }} medicines</span>
        <div class="actions">
            <a class="button button-secondary" href="{{ route('medicines.import') }}">Import</a>
            <a class="button button-secondary" href="{{ route('medicines.export', ['format' => 'xlsx']) }}">Export Excel</a>
            <a class="button button-secondary" href="{{ route('medicines.export', ['format' => 'csv']) }}">Export CSV</a>
            <a class="button" href="{{ route('medicines.create') }}">Add medicine</a>
        </div>
    </div>

    <form method="GET" class="card inline-form" role="search">
        <x-field name="q" label="Search" type="search" :value="request('q')" placeholder="Brand, generic or barcode" maxlength="100" />
        <x-select name="category_id" label="Category" :options="$categories" :value="request('category_id')" placeholder="All" />
        <x-select name="rack_id" label="Rack" :options="$racks" :value="request('rack_id')" placeholder="All" />
        <x-select name="controlled" label="Controlled drug" :options="['1' => 'Yes', '0' => 'No']" :value="request('controlled')" placeholder="All" />
        <button type="submit" class="button">Filter</button>
    </form>

    <div class="card table-wrap">
        <table>
            <thead>
                <tr><th scope="col">Medicine</th><th scope="col">Manufacturer</th><th scope="col">Category</th><th scope="col">Rack</th><th scope="col">Units</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($medicines as $medicine)
                    <tr>
                        <td>
                            <strong>{{ $medicine->label() }}</strong><br><span class="muted">{{ $medicine->generic_name }}</span>
                            @if ($medicine->is_controlled_drug)<span class="badge badge-warn">Controlled</span>@endif
                        </td>
                        <td>{{ $medicine->manufacturer->name }}</td>
                        <td>{{ $medicine->category->name }}</td>
                        <td>{{ $medicine->rack?->code }}</td>
                        <td>{{ $medicine->units->map(fn ($unit) => "{$unit->unit_name} ({$unit->conversion_factor})")->implode(', ') }}</td>
                        <td><span @class(['badge', 'badge-off' => ! $medicine->is_active])>{{ $medicine->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>
                            <div class="actions">
                                @can('purchase.create')
                                    @if ($medicine->is_active)<a class="button button-secondary" href="{{ route('stock.index', ['add' => $medicine->id]) }}">Add stock</a>@endif
                                @endcan
                                <a class="button button-secondary" href="{{ route('medicines.edit', $medicine) }}">Edit</a>
                                <x-delete-button :action="route('medicines.destroy', $medicine)" :confirm="'Delete '.$medicine->label().'?'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No medicines found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $medicines->links() }}
@endsection
