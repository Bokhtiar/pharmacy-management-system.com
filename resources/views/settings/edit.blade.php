@extends('layouts.app')

@section('title', 'Shop settings')

@section('content')
    @include('settings.tabs')

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="card form">
        @csrf
        @method('PUT')

        <h2>Pharmacy</h2>
        <div class="grid">
            <x-field name="pharmacy_name" label="Pharmacy name" :value="$settings->pharmacy_name" required maxlength="150" />
            <x-field name="drug_license_no" label="Drug license number" :value="$settings->drug_license_no" required maxlength="100" />
            <x-field name="phone" label="Phone" type="tel" :value="$settings->phone" required maxlength="30" />
            <x-field name="email" label="Email" type="email" :value="$settings->email" maxlength="150" />
        </div>
        <x-field name="address" label="Address" type="textarea" :value="$settings->address" required maxlength="1000" />
        @if ($settings->logo_url)
            <img class="logo-preview" src="{{ $settings->logo_url }}" alt="Current logo">
        @endif
        <x-field name="logo" label="Logo" type="file" accept="image/png,image/jpeg,image/webp" hint="PNG, JPG or WebP, up to 1 MB." />

        <h2>Billing and receipt</h2>
        <div class="grid">
            <x-field name="currency_symbol" label="Currency symbol" :value="$settings->currency_symbol" required maxlength="10" />
            <x-field name="default_tax_percent" label="Default VAT (%)" type="number" :value="$settings->default_tax_percent" required min="0" max="100" step="0.01" />
            <x-field name="invoice_prefix" label="Invoice prefix" :value="$settings->invoice_prefix" required maxlength="20" />
            <x-field name="return_prefix" label="Return prefix" :value="$settings->return_prefix" required maxlength="20" />
            <x-field name="po_prefix" label="Purchase order prefix" :value="$settings->po_prefix" required maxlength="20" />
            <div class="field">
                <label for="receipt_width_mm">Receipt width<span aria-hidden="true"> *</span></label>
                <select id="receipt_width_mm" name="receipt_width_mm" required>
                    @foreach ([58, 80] as $width)
                        <option value="{{ $width }}" @selected((int) old('receipt_width_mm', $settings->receipt_width_mm) === $width)>{{ $width }} mm</option>
                    @endforeach
                </select>
                @error('receipt_width_mm')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <x-field name="receipt_footer_note" label="Receipt footer note" type="textarea" :value="$settings->receipt_footer_note" maxlength="1000" />

        <h2>Stock, returns and backup</h2>
        <div class="grid">
            <x-field name="expiry_alert_days" label="Expiry alert (days before)" type="number" :value="$settings->expiry_alert_days" required min="1" max="3650" />
            <x-field name="auto_backup_time" label="Automatic backup time" type="time" :value="$settings->auto_backup_time" />
        </div>
        <x-checkbox name="allow_no_invoice_return" label="Allow returns without an invoice (manager approval needed)" :checked="$settings->allow_no_invoice_return" />
        <x-checkbox name="auto_backup_enabled" label="Back up automatically every day" :checked="$settings->auto_backup_enabled" />

        <button type="submit" class="button">Save settings</button>
    </form>
@endsection
