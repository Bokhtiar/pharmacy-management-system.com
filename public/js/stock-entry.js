'use strict';

/* The "+ Add stock" popup on the stock page. */
const stockForm = document.querySelector('[data-stock-form]');
const stockDialog = stockForm.closest('dialog');
const stockError = stockForm.querySelector('[data-stock-error]');
const stockField = (id) => document.getElementById(`stock-${id}`);
let stockMedicine = null;

function chosenUnit() {
    return stockMedicine.units.find((unit) => unit.id === Number(stockField('unit').value));
}

/** Suggest the last prices for the chosen unit, unless the user typed one. */
function suggestStockPrices() {
    const unit = chosenUnit();
    stockDialog.querySelectorAll('[data-stock-unit]').forEach((label) => { label.textContent = unit.name; });
    if (stockMedicine.last) {
        ['price', 'mrp'].forEach((name) => {
            const field = stockField(name);
            if (field.dataset.typed === undefined) field.value = (stockMedicine.last[name] * unit.factor).toFixed(2);
        });
    }
}

function updateStockSummary() {
    const unit = chosenUnit();
    const quantity = Number(stockField('qty').value || 0);
    const base = stockMedicine.units.find((item) => item.factor === 1);
    stockForm.querySelector('[data-stock-summary]').textContent = quantity > 0
        ? `Adds ${quantity * unit.factor} ${base.name}. Total cost ${(quantity * Number(stockField('price').value || 0)).toFixed(2)}.`
        : '';
}

function openStockEntry(medicine) {
    stockMedicine = medicine;
    stockForm.reset();
    stockError.hidden = true;
    ['price', 'mrp'].forEach((name) => { delete stockField(name).dataset.typed; });
    stockDialog.querySelector('[data-stock-medicine]').textContent = `${medicine.label} – ${medicine.generic_name}`;
    stockForm.querySelector('[data-stock="medicine_id"]').value = medicine.id;
    stockField('unit').replaceChildren(...medicine.units.map((unit) => new Option(
        unit.factor === 1 ? unit.name : `${unit.name} (${unit.factor})`, unit.id, unit.default_purchase, unit.default_purchase,
    )));
    stockForm.elements.supplier_id.value = String(medicine.last?.supplier_id ?? stockForm.dataset.defaultSupplier ?? '');
    suggestStockPrices();
    updateStockSummary();
    stockDialog.showModal();
    stockField('qty').focus();
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-add-stock]');
    if (button) openStockEntry(JSON.parse(button.dataset.addStock));
});
['price', 'mrp'].forEach((name) => stockField(name).addEventListener('input', (event) => { event.target.dataset.typed = ''; }));
stockField('unit').addEventListener('change', suggestStockPrices);
stockForm.addEventListener('input', updateStockSummary);

stockForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = stockForm.querySelector('button[type="submit"]');
    button.disabled = true;
    stockError.hidden = true;

    try {
        const response = await fetch(stockForm.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(stockForm) });
        const json = await response.json().catch(() => ({}));
        if (!response.ok) {
            if (response.status === 419 || response.status === 401) throw new Error('Your session has expired. Reload the page and log in again.');
            throw new Error(json.errors ? Object.values(json.errors).flat().join(' ') : json.message || 'It could not be saved. Please try again.');
        }

        // Reload the list without "add", so the popup does not open again.
        const url = new URL(window.location.href);
        url.searchParams.delete('add');
        window.location.replace(url);
    } catch (failure) {
        stockError.textContent = failure instanceof TypeError ? 'No connection to the server. Check the stock list before you try again.' : failure.message;
        stockError.hidden = false;
        button.disabled = false;
    }
});

const addNow = JSON.parse(document.querySelector('[data-add-now]').textContent);
if (addNow) openStockEntry(addNow);
