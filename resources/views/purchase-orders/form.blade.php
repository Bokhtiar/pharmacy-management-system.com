@extends('layouts.app')

@section('title', $order->exists ? 'Edit '.$order->po_number : 'New purchase order')

@section('content')
    <form method="POST" action="{{ $order->exists ? route('purchase-orders.update', $order) : route('purchase-orders.store') }}">
        @csrf
        @if ($order->exists)
            @method('PUT')
        @endif
        <div class="card grid">
            <x-select create="suppliers" name="supplier_id" label="Supplier" :options="$suppliers" :value="$order->supplier_id" required placeholder="Select" />
            <x-field name="expected_date" label="Expected date" type="date" :value="$order->expected_date?->format('Y-m-d')" />
            <x-field name="notes" label="Notes" :value="$order->notes" maxlength="1000" />
        </div>
        <x-line-items :lines="$lines" mode="purchase">
            <th scope="col">Quantity</th><th scope="col">Estimated price</th>
            <x-slot:row>
                <td><input type="number" data-field="qty_ordered" min="1" value="1" required aria-label="Quantity"></td>
                <td><input type="number" data-field="estimated_unit_price" min="0" step="0.01" aria-label="Estimated price"></td>
            </x-slot:row>
        </x-line-items>
        <button type="submit" class="button">Save order</button>
        <a class="button button-secondary" href="{{ route('purchase-orders.index') }}">Cancel</a>
    </form>
@endsection
