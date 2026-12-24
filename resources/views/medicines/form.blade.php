@extends('layouts.app')

@section('title', $medicine->exists ? 'Edit medicine' : 'Add medicine')

@php
    $units = old('units', $medicine->units->map->only(['id', 'unit_name', 'conversion_factor'])->all());
    $defaultSale = (int) old('default_sale_unit', $medicine->units->search(fn ($unit) => $unit->is_default_sale_unit) ?: 0);
    $defaultPurchase = (int) old('default_purchase_unit', $medicine->units->search(fn ($unit) => $unit->is_default_purchase_unit) ?: 0);
@endphp

@section('content')
    <form method="POST" action="{{ $medicine->exists ? route('medicines.update', $medicine) : route('medicines.store') }}" class="card form form-wide">
        @csrf
        @if ($medicine->exists)
            @method('PUT')
        @endif

        <div class="grid">
            <x-field name="brand_name" label="Brand name" :value="$medicine->brand_name" required maxlength="180" />
            <x-field name="generic_name" label="Generic name" :value="$medicine->generic_name" required maxlength="255" />
            <x-field name="strength" label="Strength" :value="$medicine->strength" required maxlength="80" placeholder="500mg" />
            <x-select name="dosage_form" label="Dosage form" :options="collect(\App\Enums\DosageForm::cases())->mapWithKeys(fn ($form) => [$form->value => ucfirst(strtolower($form->value))])" :value="$medicine->dosage_form?->value" required placeholder="Select" />
            <x-select create="manufacturers" name="manufacturer_id" label="Manufacturer" :options="$manufacturers" :value="$medicine->manufacturer_id" required placeholder="Select" />
            <x-select create="categories" name="category_id" label="Category" :options="$categories" :value="$medicine->category_id" required placeholder="Select" />
            <x-select create="racks" name="rack_id" label="Rack" :options="$racks" :value="$medicine->rack_id" placeholder="None" />
            <x-field name="barcode" label="Barcode" :value="$medicine->barcode" maxlength="100" />
            <x-field name="reorder_level_base" label="Reorder level (base units)" type="number" :value="$medicine->reorder_level_base" required min="0" />
            <x-field name="default_tax_percent" label="VAT (%)" type="number" :value="$medicine->default_tax_percent" min="0" max="100" step="0.01" hint="Leave empty to use the shop's default VAT." />
        </div>
        <x-checkbox name="is_controlled_drug" label="Controlled drug (prescription needed)" :checked="$medicine->is_controlled_drug" />
        <x-checkbox name="is_active" label="Active" :checked="$medicine->is_active" />

        <fieldset data-units data-next="{{ count($units) ? max(array_keys($units)) + 1 : 0 }}">
            <legend>Units</legend>
            <p class="hint">The smallest unit has a conversion of 1. Example: Piece 1, Strip 10, Box 100.</p>
            <div class="table-wrap">
                <table>
                    <thead><tr><th scope="col">Unit</th><th scope="col">Contains (base units)</th><th scope="col">Sell by default</th><th scope="col">Buy by default</th><th scope="col"></th></tr></thead>
                    <tbody>
                        @foreach ($units as $key => $unit)
                            @include('medicines.unit-row', ['key' => $key, 'unit' => $unit])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="unit-summary" data-unit-summary aria-live="polite"></p>
            <button type="button" class="button button-secondary" data-add-unit>Add unit</button>
            <template>@include('medicines.unit-row', ['key' => '__KEY__', 'unit' => []])</template>
        </fieldset>

        <p>
            <button type="submit" class="button">Save</button>
            @if (! $medicine->exists && auth()->user()->can('purchase.create'))
                <button type="submit" class="button button-secondary" name="next" value="stock">Save and add stock</button>
            @endif
            <a class="button button-secondary" href="{{ route('medicines.index') }}">Cancel</a>
        </p>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/medicine-form.js') }}" defer></script>
@endpush
