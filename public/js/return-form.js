'use strict';

const form = document.querySelector('[data-return-form]');
const find = (selector) => form.querySelector(selector);
const items = find('[data-return-items]');
const extraPaid = find('#extra-paid');
const toCents = (value) => Math.round(Number(value || 0) * 100);
const format = (value) => (value / 100).toFixed(2);
let newTotal = 0;
let extraTouched = Number(extraPaid.value) > 0;
let request;
let timer;

const mode = () => form.elements.mode.value;

/** Only a preview: the server calculates the refund that is saved. */
function rowValue(row) {
    const quantity = Number(row.querySelector('[data-qty]').value || 0);
    if (row.dataset.net !== undefined) {
        const { net, sold, returned } = row.dataset;
        return Math.round((net * (Number(returned) + quantity)) / sold) - Math.round((net * returned) / sold);
    }
    return Math.round(quantity * Number(row.querySelector('[data-price]').value || 0) * 100);
}

function update() {
    let credit = 0;
    [...items.rows].forEach((row) => {
        const value = rowValue(row);
        row.querySelector('[data-value]').textContent = format(value);
        credit += value;
    });

    const isExchange = mode() === 'exchange';
    form.querySelectorAll('[data-mode-panel]').forEach((panel) => {
        const active = panel.dataset.modePanel === mode();
        panel.hidden = !active;
        // Disabled fields are not sent or validated.
        panel.querySelectorAll('input, select').forEach((field) => { field.disabled = !active; });
    });

    const net = isExchange ? newTotal - credit : -credit;
    find('[data-credit]').textContent = format(credit);
    find('[data-new-total]').textContent = format(newTotal);
    find('[data-net-label]').textContent = net > 0 ? 'Customer pays' : isExchange ? 'Cash back to customer' : 'Refund to customer';
    find('[data-net-amount]').textContent = format(Math.abs(net));
    if (isExchange && !extraTouched) extraPaid.value = format(Math.max(0, net));
}

/** Price the new medicines with the same rules as the POS. */
function quote() {
    clearTimeout(timer);
    request?.abort();
    timer = setTimeout(async () => {
        const rows = [...form.querySelectorAll('[data-line-body] tr')];
        const error = find('[data-quote-error]');
        const value = (row, name) => row.querySelector(`[data-field="${name}"]`).value;
        newTotal = 0;
        error.hidden = true;
        form.elements.expected_total.value = '';

        if (rows.length > 0) {
            request = new AbortController();
            try {
                const response = await fetch(form.dataset.quoteUrl, {
                    method: 'POST',
                    signal: request.signal,
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                    body: JSON.stringify({ lines: rows.map((row) => ({ medicine_id: value(row, 'medicine_id'), unit_id: value(row, 'unit_id'), qty: value(row, 'qty'), discount_amount: value(row, 'discount_amount') || '0' })) }),
                });
                const json = await response.json();
                if (!response.ok) throw new Error(json.errors ? Object.values(json.errors).flat().join(' ') : json.message);
                newTotal = toCents(json.data.total);
                form.elements.expected_total.value = json.data.total;
            } catch (failure) {
                if (failure.name === 'AbortError') return;
                error.textContent = failure.message || 'The price could not be loaded. Try again.';
                error.hidden = false;
            }
        }
        update();
    }, 250);
}

/* Returns without an invoice: choose the batch printed on the pack. */
const batchSearch = find('#batch-search');
if (batchSearch) {
    const list = find('[data-batch-results]');
    const cell = (...children) => {
        const td = document.createElement('td');
        td.append(...children);
        return td;
    };
    const input = (properties, name) => {
        const field = Object.assign(document.createElement('input'), properties);
        if (name) field.dataset[name] = '';
        return field;
    };

    const addBatch = (batch) => {
        if (form.elements[`items[${batch.id}][qty]`]) return;
        const name = (field) => `items[${batch.id}][${field}]`;
        const row = document.createElement('tr');
        const value = cell('0.00');
        value.className = 'number';
        value.dataset.value = '';
        const remove = Object.assign(document.createElement('button'), { type: 'button', className: 'button button-danger', textContent: 'Remove' });
        remove.addEventListener('click', () => { row.remove(); update(); });
        row.append(
            cell(batch.label), cell(`${batch.batch} (exp ${batch.expiry})`),
            cell(input({ type: 'number', name: name('unit_price'), value: batch.unit_price ?? batch.mrp, min: 0, max: batch.mrp, step: '0.0001', required: true, ariaLabel: `Refund price of ${batch.label}` }, 'price')),
            cell(input({ type: 'number', name: name('qty'), value: batch.qty ?? 1, min: 1, required: true, ariaLabel: `Quantity of ${batch.label}` }, 'qty')),
            cell(input({ type: 'hidden', name: name('restock'), value: '0' }), input({ type: 'checkbox', name: name('restock'), value: '1', checked: batch.can_restock && batch.restock !== '0', disabled: !batch.can_restock, ariaLabel: `Put ${batch.label} back in stock` })),
            value, cell(remove),
        );
        items.append(row);
        update();
    };

    let searchTimer;
    batchSearch.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(async () => {
            const term = batchSearch.value.trim();
            list.hidden = !term;
            if (!term) return;
            try {
                const url = new URL(form.dataset.batchesUrl);
                url.searchParams.set('q', term);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error();
                const { data } = await response.json();
                list.replaceChildren(...(data.length ? data : [null]).map((batch) => {
                    const item = document.createElement('li');
                    if (!batch) {
                        item.textContent = 'No batch found.';
                        return item;
                    }
                    const button = Object.assign(document.createElement('button'), { type: 'button', textContent: `${batch.label} – batch ${batch.batch}, exp ${batch.expiry}` });
                    button.addEventListener('click', () => { addBatch(batch); batchSearch.value = ''; list.hidden = true; });
                    item.append(button);
                    return item;
                }));
            } catch {
                list.textContent = 'Search failed. Try again.';
            }
        }, 250);
    });
    JSON.parse(find('[data-old-batches]').textContent).forEach(addBatch);
}

extraPaid.addEventListener('input', () => { extraTouched = true; });
form.addEventListener('input', update);
form.addEventListener('lines:changed', quote);
document.addEventListener('DOMContentLoaded', () => { update(); quote(); });
