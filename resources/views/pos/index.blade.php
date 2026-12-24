@extends('layouts.app')

@section('title', 'POS')

@section('content')
    @if ($shift === null)
        <div class="card">
            <p>Open a cash shift before selling.</p>
            <a class="button" href="{{ route('shifts.index') }}">Open shift</a>
        </div>
    @else
        <div class="pos" data-pos
             data-medicines-url="{{ route('pos.medicines') }}" data-quote-url="{{ route('pos.quote') }}" data-sale-url="{{ route('pos.store') }}"
             data-held-url="{{ route('pos.held') }}" data-customers-url="{{ route('customers.index') }}" data-prescriptions-url="{{ route('prescriptions.store') }}">
            <section class="card" aria-label="Medicines">
                <div class="field">
                    <label for="pos-search">Search medicine <kbd>F2</kbd></label>
                    <input id="pos-search" type="search" autocomplete="off" autofocus placeholder="Brand, generic or barcode" maxlength="100">
                </div>
                <div class="pos-results" data-results aria-live="polite"><p class="muted">Type to search, or scan a barcode. Enter adds the first result.</p></div>
            </section>

            <section class="card pos-cart" aria-label="Cart">
                <div class="toolbar">
                    <div class="pos-customer">
                        <span data-customer-label>Walk-in customer</span>
                        <button type="button" class="button button-secondary" data-open-dialog="customer-dialog">Customer</button>
                        <button type="button" class="button button-secondary" data-clear-customer hidden>Remove</button>
                    </div>
                    <button type="button" class="button button-secondary" data-show-held>Held bills</button>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th scope="col">Medicine</th><th scope="col">Unit</th><th scope="col">Qty</th><th scope="col">Discount</th><th scope="col" class="number">Total</th><th scope="col"></th></tr></thead>
                        <tbody data-cart></tbody>
                    </table>
                </div>
                <p class="muted" data-cart-empty>The cart is empty.</p>
                <div class="pos-rx" data-prescription hidden>
                    <p><span data-prescription-reason></span> <strong data-prescription-label>Attach one, then press Pay.</strong></p>
                    <button type="button" class="button button-secondary" data-open-dialog="prescription-dialog">Attach prescription</button>
                </div>

                <div class="field pos-discount">
                    <label for="invoice-discount">Invoice discount (amount, not %)</label>
                    <input id="invoice-discount" type="number" min="0" step="0.01" value="0">
                    <p class="hint">Your limit is {{ $maxDiscount }}% including line discounts.</p>
                </div>
                <dl class="totals" aria-live="polite">
                    <dt>Subtotal</dt><dd data-subtotal>0.00</dd>
                    <dt>Discount</dt><dd data-discount>0.00</dd>
                    <dt>VAT</dt><dd data-tax>0.00</dd>
                    <dt class="grand">Total</dt><dd class="grand" data-total>0.00</dd>
                </dl>
                <div class="alert alert-error" role="alert" data-error hidden></div>
                <div class="actions">
                    <button type="button" class="button pos-pay" data-pay disabled>Pay <kbd>F9</kbd></button>
                    <button type="button" class="button button-secondary" data-hold disabled>Hold <kbd>F8</kbd></button>
                    <button type="button" class="button button-danger" data-clear disabled>Clear</button>
                </div>
            </section>

            <x-dialog id="customer-dialog" title="Customer">
                <div class="field">
                    <label for="customer-search">Search by name or phone</label>
                    <input id="customer-search" type="search" autocomplete="off" maxlength="100">
                </div>
                <div data-customer-results aria-live="polite"></div>
                <h3>New customer</h3>
                <form data-customer-form>
                    <div class="grid">
                        <div class="field"><label for="new-name">Name</label><input id="new-name" name="full_name" required maxlength="120"></div>
                        <div class="field"><label for="new-phone">Phone</label><input id="new-phone" name="phone" type="tel" required maxlength="30"></div>
                    </div>
                    <p class="field-error" data-form-error hidden></p>
                    <button type="submit" class="button">Add and select</button>
                </form>
            </x-dialog>

            <x-dialog id="prescription-dialog" title="Prescription">
                <p class="alert alert-error" data-prescription-reason></p>
                <div data-saved-prescriptions></div>
                <form data-prescription-form>
                    <div class="field"><label for="rx-file">Image or PDF</label><input id="rx-file" name="file" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" required></div>
                    <div class="field"><label for="rx-doctor">Doctor</label><input id="rx-doctor" name="doctor_name" maxlength="120"></div>
                    <p class="field-error" data-form-error hidden></p>
                    <button type="submit" class="button">Upload and attach</button>
                </form>
            </x-dialog>

            <x-dialog id="held-dialog" title="Held bills"><div data-held aria-live="polite"></div></x-dialog>

            <x-dialog id="pay-dialog" title="Payment">
                <p class="pay-total">Total <strong data-pay-total></strong></p>
                <form data-pay-form>
                    <div data-payments></div>
                    <button type="button" class="button button-secondary" data-add-payment>Split payment</button>
                    <dl class="totals" aria-live="polite">
                        <dt>Change</dt><dd data-change>0.00</dd>
                        <dt>Due</dt><dd data-due>0.00</dd>
                    </dl>
                    <p class="field-error" data-form-error hidden></p>
                    <button type="submit" class="button pos-pay">Complete sale</button>
                </form>
                <template data-payment-template>
                    <div class="payment-row">
                        <select data-method aria-label="Payment method">
                            @foreach ($paymentMethods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        </select>
                        <input type="number" data-amount min="0" step="0.01" aria-label="Amount">
                        <input type="text" data-ref placeholder="Transaction ID" maxlength="100" aria-label="Transaction ID">
                        <button type="button" class="button button-danger" data-remove-payment aria-label="Remove payment">×</button>
                    </div>
                </template>
            </x-dialog>

            <x-dialog id="done-dialog" title="Sale completed">
                <p data-done-text></p>
                <div class="actions">
                    <a class="button" data-done-receipt target="_blank" rel="noopener">Print receipt</a>
                    <a class="button button-secondary" data-done-invoice>View invoice</a>
                    <button type="button" class="button button-secondary" data-close-dialog>New sale</button>
                </div>
            </x-dialog>
        </div>
    @endif
@endsection

@if ($shift !== null)
    @push('scripts')
        <script src="{{ asset('js/pos.js') }}" defer></script>
    @endpush
@endif
