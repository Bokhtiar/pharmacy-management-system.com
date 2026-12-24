'use strict';

const pos = document.querySelector('[data-pos]');
const $ = (selector, root = pos) => root.querySelector(selector);
const dialog = (id) => document.getElementById(id);
const cents = (value) => Math.round(Number(value || 0) * 100);
const money = (value) => (value / 100).toFixed(2);

const cart = { lines: [], customer: null, prescription: null, heldId: null };
let nextKey = 1;
let quote = null;
let quoteRequest;
let quoteTimer;
let requestId;

/** Build an element without ever putting data into HTML. */
function el(tag, props = {}, ...children) {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children);
    return node;
}

async function api(url, { method = 'GET', body, signal } = {}) {
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content };
    const isForm = body instanceof FormData;
    if (body && !isForm) headers['Content-Type'] = 'application/json';

    let response;
    try {
        response = await fetch(url, { method, headers, signal, body: isForm || !body ? body : JSON.stringify(body) });
    } catch (error) {
        if (error.name === 'AbortError') throw error;
        throw new Error('No connection to the server. Check the network and try again.');
    }
    if (response.status === 204) return null;

    const json = await response.json().catch(() => ({}));
    if (!response.ok) {
        if (response.status === 419 || response.status === 401) throw new Error('Your session has expired. Reload the page and log in again.');
        throw new Error(json.errors ? Object.values(json.errors).flat().join(' ') : json.message || 'Something went wrong. Please try again.');
    }
    return json.data;
}

function showError(message, target = $('[data-error]')) {
    target.textContent = message || '';
    target.hidden = !message;
}

/* ---------- Medicines ---------- */
const search = $('#pos-search');
const results = $('[data-results]');
let searchTimer;
let searchRequest;

/** Two lines: name and price, then stock, rack and batch. */
function medicineCard(medicine) {
    const unit = medicine.units.find((item) => item.default_sale) || medicine.units[0];
    const inStock = medicine.stock > 0;
    const details = [medicine.rack && `Rack ${medicine.rack}`, medicine.batch && `Batch ${medicine.batch.number}, exp ${medicine.batch.expiry}`].filter(Boolean);
    const stockRow = el('span', { className: 'pos-row' },
        el('small', {}, el('span', { className: 'pos-stock', textContent: inStock ? `${medicine.stock} ${medicine.base_unit} in stock` : 'Out of stock' }), details.length ? ` · ${details.join(' · ')}` : ''));
    if (medicine.is_controlled_drug) stockRow.append(el('span', { className: 'badge badge-warn', textContent: 'Prescription needed' }));

    const card = el('button', { type: 'button', className: 'pos-medicine', disabled: !inStock },
        el('span', { className: 'pos-row' },
            el('span', {}, el('strong', { textContent: medicine.label }), ' ', el('small', { textContent: medicine.generic_name })),
            el('strong', { className: 'pos-price', textContent: unit.price ? medicine.units.map((item) => `${item.name} ${item.price}`).join(' · ') : '' })),
        stockRow);
    card.addEventListener('click', () => addLine(medicine, unit.id));
    return card;
}

async function runSearch() {
    const term = search.value.trim();
    searchRequest?.abort();
    if (!term) {
        results.replaceChildren(el('p', { className: 'muted', textContent: 'Type to search, or scan a barcode.' }));
        return;
    }
    searchRequest = new AbortController();
    results.replaceChildren(el('p', { className: 'muted', textContent: 'Searching…' }));
    try {
        const url = new URL(pos.dataset.medicinesUrl);
        url.searchParams.set('q', term);
        const medicines = await api(url, { signal: searchRequest.signal });
        if (medicines.length === 0) {
            results.replaceChildren(el('p', { className: 'muted', textContent: 'No medicine found.' }));
            return;
        }
        results.replaceChildren(...medicines.flatMap((medicine) => [
            medicineCard(medicine),
            ...(medicine.alternatives.length ? [el('div', { className: 'pos-alternatives' },
                el('p', { textContent: `Same as ${medicine.label}:` }), ...medicine.alternatives.map(medicineCard))] : []),
        ]));
    } catch (error) {
        if (error.name !== 'AbortError') results.replaceChildren(el('p', { className: 'field-error', textContent: error.message }));
    }
}

search.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(runSearch, 200);
});
search.addEventListener('keydown', async (event) => {
    if (event.key !== 'Enter') return;
    event.preventDefault();
    // A barcode scanner types faster than the search delay, so search now.
    clearTimeout(searchTimer);
    await runSearch();
    results.querySelector('.pos-medicine:not(:disabled)')?.click();
});

/* ---------- Cart ---------- */
const body = $('[data-cart]');

function addLine(medicine, unitId, qty = 1, discount = '0') {
    const existing = cart.lines.find((line) => line.medicine.id === medicine.id && line.unitId === unitId && cents(line.discount) === 0);
    if (existing && cents(discount) === 0) {
        existing.qty += qty;
        existing.row.querySelector('[data-qty]').value = existing.qty;
    } else {
        const line = { key: nextKey++, medicine, unitId, qty, discount };
        line.row = lineRow(line);
        cart.lines.push(line);
        body.append(line.row);
    }
    search.value = '';
    runSearch();
    search.focus();
    changed();
}

function lineRow(line) {
    const unit = el('select', { ariaLabel: `Unit of ${line.medicine.label}` }, ...line.medicine.units.map((item) => new Option(item.name, item.id, false, item.id === line.unitId)));
    const qty = el('input', { type: 'number', min: 1, step: 1, value: line.qty, ariaLabel: `Quantity of ${line.medicine.label}` });
    const discount = el('input', { type: 'number', min: 0, step: '0.01', value: line.discount, ariaLabel: `Discount on ${line.medicine.label}` });
    const remove = el('button', { type: 'button', className: 'button button-danger', textContent: '×', ariaLabel: `Remove ${line.medicine.label}` });
    qty.dataset.qty = '';

    unit.addEventListener('change', () => { line.unitId = Number(unit.value); changed(); });
    qty.addEventListener('input', () => { line.qty = Number(qty.value); changed(); });
    discount.addEventListener('input', () => { line.discount = discount.value; changed(); });
    remove.addEventListener('click', () => {
        cart.lines = cart.lines.filter((item) => item !== line);
        line.row.remove();
        changed();
    });

    line.detail = el('small', { className: 'muted' });
    line.total = el('td', { className: 'number' });
    return el('tr', {}, el('td', {}, el('strong', { textContent: line.medicine.label }), el('br'), line.detail), el('td', {}, unit), el('td', {}, qty), el('td', {}, discount), line.total, el('td', {}, remove));
}

function cartData() {
    return {
        lines: Object.fromEntries(cart.lines.map((line) => [line.key, { medicine_id: line.medicine.id, unit_id: line.unitId, qty: line.qty, discount_amount: line.discount || '0' }])),
        invoice_discount: $('#invoice-discount').value || '0',
        customer_id: cart.customer?.id ?? null,
        prescription_id: cart.prescription?.id ?? null,
        held_sale_id: cart.heldId,
    };
}

/** The server prices the cart; until it answers the cart cannot be paid. */
function changed() {
    quote = null;
    $('[data-cart-empty]').hidden = cart.lines.length > 0;
    $('[data-clear]').disabled = cart.lines.length === 0;
    updateButtons();
    clearTimeout(quoteTimer);
    quoteRequest?.abort();
    if (cart.lines.length === 0) {
        showError('');
        renderQuote({ lines: {}, subtotal: '0.00', discount: '0.00', tax: '0.00', total: '0.00', needs_prescription: false });
        return;
    }
    quoteTimer = setTimeout(loadQuote, 200);
}

async function loadQuote() {
    if (cart.lines.some((line) => !Number.isInteger(line.qty) || line.qty < 1)) {
        showError('Enter a whole quantity for every line.');
        return;
    }
    quoteRequest = new AbortController();
    try {
        quote = await api(pos.dataset.quoteUrl, { method: 'POST', body: cartData(), signal: quoteRequest.signal });
        showError('');
        renderQuote(quote);
    } catch (error) {
        if (error.name !== 'AbortError') showError(error.message);
    }
    updateButtons();
}

function renderQuote(data) {
    cart.lines.forEach((line) => {
        line.total.textContent = data.lines[line.key]?.total ?? '';
        line.detail.textContent = data.lines[line.key]?.batches.join('; ') ?? '';
    });
    ['subtotal', 'discount', 'tax', 'total'].forEach((name) => { $(`[data-${name}]`).textContent = data[name]; });
    $('[data-prescription]').hidden = !data.needs_prescription;
    const controlled = [...new Set(cart.lines.filter((line) => line.medicine.is_controlled_drug).map((line) => line.medicine.label))];
    document.querySelectorAll('[data-prescription-reason]').forEach((node) => {
        node.textContent = `${controlled.join(', ') || 'This cart'} cannot be sold without a prescription.`;
    });
}

function updateButtons() {
    $('[data-pay]').disabled = !quote;
    $('[data-hold]').disabled = !quote;
}

function reset() {
    cart.lines.forEach((line) => line.row.remove());
    Object.assign(cart, { lines: [], heldId: null });
    setPrescription(null);
    setCustomer(null);
    $('#invoice-discount').value = '0';
    changed();
    search.focus();
}

$('#invoice-discount').addEventListener('input', changed);
$('[data-clear]').addEventListener('click', () => { if (window.confirm('Clear the cart?')) reset(); });

/* ---------- Customer and prescription ---------- */
function setCustomer(customer) {
    cart.customer = customer;
    // A prescription of another customer cannot be used; one without a customer can.
    if (cart.prescription?.customerId) setPrescription(null);
    $('[data-customer-label]').textContent = customer ? `${customer.full_name} (${customer.phone}), due ${customer.current_due}` : 'Walk-in customer';
    $('[data-clear-customer]').hidden = !customer;
}

function setPrescription(prescription) {
    cart.prescription = prescription;
    $('[data-prescription]').classList.toggle('pos-rx-done', Boolean(prescription));
    $('[data-prescription-label]').textContent = prescription ? `${prescription.label} attached. You can take payment.` : 'Attach one, then press Pay.';
    updateButtons();
}

$('[data-clear-customer]').addEventListener('click', () => setCustomer(null));

let customerTimer;
$('#customer-search').addEventListener('input', (event) => {
    clearTimeout(customerTimer);
    customerTimer = setTimeout(async () => {
        const list = $('[data-customer-results]');
        const url = new URL(pos.dataset.customersUrl);
        url.searchParams.set('q', event.target.value.trim());
        try {
            const customers = await api(url);
            list.replaceChildren(...(customers.length ? customers.map((customer) => {
                const button = el('button', { type: 'button', className: 'pos-medicine', textContent: `${customer.full_name} · ${customer.phone} · due ${customer.current_due}` });
                button.addEventListener('click', () => { setCustomer(customer); dialog('customer-dialog').close(); });
                return button;
            }) : [el('p', { className: 'muted', textContent: 'No customer found.' })]));
        } catch (error) {
            list.replaceChildren(el('p', { className: 'field-error', textContent: error.message }));
        }
    }, 250);
});

/** Send a dialog form in the background and show its errors inside the dialog. */
function handleForm(form, submit) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = $('button[type="submit"]', form);
        const error = $('[data-form-error]', form);
        showError('', error);
        button.disabled = true;
        try {
            await submit();
        } catch (failure) {
            showError(failure.message, error);
        } finally {
            button.disabled = false;
        }
    });
}

const customerForm = $('[data-customer-form]');
handleForm(customerForm, async () => {
    setCustomer(await api(pos.dataset.customersUrl, { method: 'POST', body: Object.fromEntries(new FormData(customerForm)) }));
    customerForm.reset();
    dialog('customer-dialog').close();
});

const prescriptionForm = $('[data-prescription-form]');
handleForm(prescriptionForm, async () => {
    const data = new FormData(prescriptionForm);
    if (cart.customer) data.set('customer_id', cart.customer.id);
    const saved = await api(pos.dataset.prescriptionsUrl, { method: 'POST', body: data });
    setPrescription({ id: saved.id, label: 'Prescription', customerId: cart.customer?.id });
    prescriptionForm.reset();
    dialog('prescription-dialog').close();
});

$('[data-open-dialog="prescription-dialog"]').addEventListener('click', async () => {
    const list = $('[data-saved-prescriptions]');
    list.replaceChildren();
    if (!cart.customer) return;
    try {
        const saved = await api(`${pos.dataset.customersUrl}/${cart.customer.id}/prescriptions`);
        list.replaceChildren(...saved.map((prescription) => {
            const button = el('button', { type: 'button', className: 'pos-medicine', textContent: prescription.label });
            button.addEventListener('click', () => { setPrescription({ ...prescription, customerId: cart.customer.id }); dialog('prescription-dialog').close(); });
            return button;
        }));
    } catch (error) {
        list.replaceChildren(el('p', { className: 'field-error', textContent: error.message }));
    }
});

/* ---------- Hold and resume ---------- */
async function hold() {
    $('[data-hold]').disabled = true;
    try {
        await api(pos.dataset.heldUrl, { method: 'POST', body: cartData() });
        reset();
    } catch (error) {
        showError(error.message);
        updateButtons();
    }
}

async function showHeld() {
    const list = $('[data-held]');
    list.replaceChildren(el('p', { className: 'muted', textContent: 'Loading…' }));
    if (!dialog('held-dialog').open) dialog('held-dialog').showModal();
    try {
        const sales = await api(pos.dataset.heldUrl);
        list.replaceChildren(...(sales.length ? sales.map(heldRow) : [el('p', { className: 'muted', textContent: 'No held bills.' })]));
    } catch (error) {
        list.replaceChildren(el('p', { className: 'field-error', textContent: error.message }));
    }
}

function heldRow(sale) {
    const resume = el('button', { type: 'button', className: 'button', textContent: 'Resume' });
    const remove = el('button', { type: 'button', className: 'button button-danger', textContent: 'Delete' });
    resume.addEventListener('click', () => {
        if (cart.lines.length && !window.confirm('Replace the current cart?')) return;
        reset();
        cart.heldId = sale.id;
        setCustomer(sale.customer);
        if (sale.prescription_id) setPrescription({ id: sale.prescription_id, label: 'Prescription', customerId: sale.customer?.id });
        $('#invoice-discount').value = sale.invoice_discount;
        sale.lines.forEach((line) => addLine(line.medicine, line.unit_id, line.qty, line.discount_amount));
        dialog('held-dialog').close();
    });
    remove.addEventListener('click', async () => {
        if (!window.confirm(`Delete ${sale.number}?`)) return;
        try {
            await api(`${pos.dataset.heldUrl}/${sale.id}`, { method: 'DELETE' });
        } catch (error) {
            window.alert(error.message);
        }
        if (cart.heldId === sale.id) cart.heldId = null;
        showHeld();
    });
    return el('div', { className: 'held-row' },
        el('span', { textContent: `${sale.number} · ${sale.customer?.full_name ?? 'Walk-in'} · ${sale.lines.length} lines · ${sale.total} · ${sale.cashier}, ${sale.held_at}` }),
        el('span', { className: 'actions' }, resume, remove));
}

$('[data-hold]').addEventListener('click', hold);
$('[data-show-held]').addEventListener('click', showHeld);

/* ---------- Payment ---------- */
const payments = $('[data-payments]');
const payForm = $('[data-pay-form]');

function addPayment(amount) {
    const row = $('[data-payment-template]').content.cloneNode(true).firstElementChild;
    $('[data-amount]', row).value = amount;
    payments.append(row);
    updatePayment();
    $('[data-amount]', row).select();
}

function paymentRows() {
    return [...payments.children].map((row) => ({
        payment_method: $('[data-method]', row).value,
        amount: $('[data-amount]', row).value,
        transaction_ref: $('[data-ref]', row).value || null,
    })).filter((payment) => cents(payment.amount) > 0);
}

function updatePayment() {
    const difference = paymentRows().reduce((sum, payment) => sum + cents(payment.amount), 0) - cents(quote.total);
    $('[data-change]').textContent = money(Math.max(0, difference));
    $('[data-due]').textContent = money(Math.max(0, -difference));
    [...payments.children].forEach((row) => { $('[data-ref]', row).hidden = $('[data-method]', row).value === 'CASH'; });
}

function openPayment() {
    if ($('[data-pay]').disabled) return;
    if (quote.needs_prescription && !cart.prescription) {
        $('[data-open-dialog="prescription-dialog"]').click();
        return;
    }
    requestId = crypto.randomUUID?.() ?? '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));
    payments.replaceChildren();
    showError('', $('[data-form-error]', payForm));
    $('[data-pay-total]').textContent = quote.total;
    dialog('pay-dialog').showModal();
    addPayment(quote.total);
}

$('[data-pay]').addEventListener('click', openPayment);
$('[data-add-payment]').addEventListener('click', () => addPayment($('[data-due]').textContent));
payments.addEventListener('input', updatePayment);
payments.addEventListener('click', (event) => {
    if (event.target.matches('[data-remove-payment]')) {
        event.target.closest('.payment-row').remove();
        updatePayment();
    }
});

handleForm(payForm, async () => {
    const sale = await api(pos.dataset.saleUrl, { method: 'POST', body: { ...cartData(), payments: paymentRows(), expected_total: quote.total, request_id: requestId } });
    dialog('pay-dialog').close();
    reset();
    $('[data-done-text]').textContent = `${sale.invoice_no}: total ${sale.total}, change ${sale.change}, due ${sale.due}.`;
    $('[data-done-receipt]').href = sale.receipt_url;
    $('[data-done-invoice]').href = sale.url;
    dialog('done-dialog').showModal();
});

document.addEventListener('keydown', (event) => {
    if (document.querySelector('dialog[open]')) return;
    const action = { F2: () => search.focus(), F8: () => $('[data-hold]').click(), F9: openPayment }[event.key];
    if (action) {
        event.preventDefault();
        action();
    }
});
dialog('done-dialog').addEventListener('close', () => search.focus());
