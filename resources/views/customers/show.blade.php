@extends('layouts.app')

@section('title', $customer->full_name)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>Current due</dt><dd>{{ $customer->current_due }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $customer->phone }}</dd></div>
            <div><dt>Address</dt><dd>{{ $customer->address ?? '–' }}</dd></div>
            <div><dt>Notes</dt><dd>{{ $customer->notes ?? '–' }}</dd></div>
        </dl>
        <div class="actions">
            <button type="button" class="button" data-open-dialog="collect-dialog" @disabled($customer->current_due <= 0)>Collect payment</button>
            <button type="button" class="button button-secondary" data-open-dialog="prescription-dialog">Add prescription</button>
            <a class="button button-secondary" href="{{ route('customers.edit', $customer) }}">Edit</a>
            <x-delete-button :action="route('customers.destroy', $customer)" :confirm="'Delete '.$customer->full_name.'?'" />
        </div>
    </div>

    <h2>Due ledger</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Date</th><th scope="col">Entry</th><th scope="col">Method</th><th scope="col">Reference</th><th scope="col" class="number">Debit</th><th scope="col" class="number">Credit</th><th scope="col" class="number">Balance</th><th scope="col">By</th></tr></thead>
            <tbody>
                @forelse ($ledger as $entry)
                    <tr>
                        <td>{{ $entry->created_at->format('d M Y, h:i A') }}</td>
                        <td>{{ str($entry->entry_type->value)->replace('_', ' ')->lower()->ucfirst() }}</td>
                        <td>{{ $entry->payment_method?->label() }}</td>
                        <td>{{ $entry->transaction_ref }} {{ $entry->notes }}</td>
                        <td class="number">{{ $entry->debit }}</td><td class="number">{{ $entry->credit }}</td><td class="number">{{ $entry->balance_after }}</td>
                        <td>{{ $entry->creator->full_name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">No entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $ledger->links() }}

    <h2>Purchase history</h2>
    <div class="card table-wrap">
        <table>
            <thead><tr><th scope="col">Invoice</th><th scope="col">Date</th><th scope="col" class="number">Total</th><th scope="col" class="number">Due</th><th scope="col">Status</th></tr></thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr><td><a href="{{ route('sales.show', $sale) }}">{{ $sale->invoice_no }}</a></td><td>{{ $sale->sold_at->format('d M Y, h:i A') }}</td><td class="number">{{ $sale->grand_total }}</td><td class="number">{{ $sale->due_amount }}</td><td>{{ $sale->status->label() }}</td></tr>
                @empty
                    <tr><td colspan="5">No purchases yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $sales->links() }}

    <h2>Prescriptions</h2>
    <div class="prescriptions">
        @forelse ($prescriptions as $prescription)
            <a class="card" href="{{ route('prescriptions.file', $prescription) }}" target="_blank" rel="noopener">
                @if (str_ends_with($prescription->file_url, '.pdf'))
                    <span class="file-icon">PDF</span>
                @else
                    <img src="{{ route('prescriptions.file', $prescription) }}" alt="Prescription" loading="lazy">
                @endif
                <span>{{ $prescription->doctor_name ?? 'Prescription' }}</span>
                <span class="muted">{{ $prescription->hospital_name }} {{ ($prescription->prescription_date ?? $prescription->created_at)->format('d M Y') }}</span>
            </a>
        @empty
            <p class="muted">No prescriptions yet.</p>
        @endforelse
    </div>

    <x-dialog id="collect-dialog" title="Collect payment" :open="$errors->hasAny(['amount', 'payment_method', 'shift'])">
        @unless ($hasShift)
            <p class="alert alert-error">You have no open shift, so you cannot collect cash. <a href="{{ route('shifts.index') }}">Open a shift</a></p>
        @endunless
        <form method="POST" action="{{ route('customers.collect', $customer) }}">
            @csrf
            <x-field name="amount" label="Amount" type="number" :value="$customer->current_due" required min="0.01" :max="$customer->current_due" step="0.01" />
            <x-select name="payment_method" label="Method" :options="\App\Enums\PaymentMethod::options(\App\Enums\PaymentMethod::forCustomers())" required />
            <x-field name="transaction_ref" label="Transaction ID" maxlength="100" />
            <button type="submit" class="button">Save payment</button>
        </form>
    </x-dialog>

    <x-dialog id="prescription-dialog" title="Add prescription" :open="$errors->hasAny(['file', 'doctor_name', 'hospital_name', 'prescription_date'])">
        <form method="POST" action="{{ route('prescriptions.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="customer_id" value="{{ $customer->id }}">
            <x-field name="file" label="Image or PDF" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required hint="Up to 2 MB." />
            <x-field name="doctor_name" label="Doctor" maxlength="120" />
            <x-field name="hospital_name" label="Hospital" maxlength="150" />
            <x-field name="prescription_date" label="Date" type="date" :max="today()->format('Y-m-d')" />
            <button type="submit" class="button">Upload</button>
        </form>
    </x-dialog>
@endsection
