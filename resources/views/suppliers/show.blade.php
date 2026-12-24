@extends('layouts.app')

@section('title', $supplier->name)

@section('content')
    <div class="card">
        <dl class="details">
            <div><dt>Current due</dt><dd>{{ $supplier->current_due }}</dd></div>
            <div><dt>Contact</dt><dd>{{ $supplier->contact_person ?? '–' }}</dd></div>
            <div><dt>Phone</dt><dd>{{ $supplier->phone }}</dd></div>
            <div><dt>Email</dt><dd>{{ $supplier->email ?? '–' }}</dd></div>
            <div><dt>Address</dt><dd>{{ $supplier->address ?? '–' }}</dd></div>
        </dl>
        <div class="actions">
            <button type="button" class="button" data-open-dialog="pay-dialog" @disabled($supplier->current_due <= 0)>Pay supplier</button>
            <a class="button button-secondary" href="{{ route('purchases.create', ['supplier_id' => $supplier->id]) }}">Receive stock</a>
            <a class="button button-secondary" href="{{ route('purchase-returns.create', ['supplier_id' => $supplier->id]) }}">Return stock</a>
            <a class="button button-secondary" href="{{ route('suppliers.edit', $supplier) }}">Edit</a>
            <x-delete-button :action="route('suppliers.destroy', $supplier)" :confirm="'Delete '.$supplier->name.'?'" />
        </div>
    </div>

    <h2>Ledger</h2>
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
                        <td class="number">{{ $entry->debit }}</td>
                        <td class="number">{{ $entry->credit }}</td>
                        <td class="number">{{ $entry->balance_after }}</td>
                        <td>{{ $entry->creator->full_name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">No entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $ledger->links() }}

    <x-dialog id="pay-dialog" title="Pay supplier" :open="$errors->hasAny(['amount', 'payment_method'])">
        <form method="POST" action="{{ route('suppliers.pay', $supplier) }}">
            @csrf
            <x-field name="amount" label="Amount" type="number" :value="$supplier->current_due" required min="0.01" :max="$supplier->current_due" step="0.01" />
            <x-select name="payment_method" label="Method" :options="\App\Enums\PaymentMethod::options(\App\Enums\PaymentMethod::forSuppliers())" required />
            <x-checkbox name="from_drawer" label="Cash is taken from my cash drawer" />
            <x-field name="transaction_ref" label="Transaction or cheque number" maxlength="100" />
            <x-field name="notes" label="Notes" maxlength="1000" />
            <button type="submit" class="button">Save payment</button>
        </form>
    </x-dialog>
@endsection
