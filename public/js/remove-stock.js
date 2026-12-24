'use strict';

/* The "Remove stock" popup on the adjustments page: pick a batch, then say how many and why. */
const removeDialog = document.getElementById('remove-stock-dialog');
const removeForm = removeDialog.querySelector('[data-remove-form]');
const batchStep = removeDialog.querySelector('[data-batch-step]');
const batchSearch = document.getElementById('batch-search');
const batchResults = removeDialog.querySelector('[data-batch-results]');
const removeError = removeDialog.querySelector('[data-remove-error]');
const removeField = (id) => document.getElementById(`remove-${id}`);
let chosenBatch = null;
let batchTimer;
let batchRequest;

function node(tag, props = {}, ...children) {
    const element = Object.assign(document.createElement(tag), props);
    element.append(...children);
    return element;
}

async function readJson(response) {
    const json = await response.json().catch(() => ({}));
    if (response.ok) return json;
    if (response.status === 419 || response.status === 401) throw new Error('Your session has expired. Reload the page and log in again.');
    throw new Error(json.errors ? Object.values(json.errors).flat().join(' ') : json.message || 'Something went wrong. Please try again.');
}

function showBatchMessage(text) {
    batchResults.replaceChildren(node('p', { className: 'muted', textContent: text }));
}

function batchCard(batch) {
    const card = node('button', { type: 'button', className: 'pos-medicine' },
        node('span', { className: 'pos-row' },
            node('strong', { textContent: batch.medicine }),
            node('span', { className: 'pos-stock', textContent: `${batch.stock} ${batch.base_unit}` })),
        node('span', { className: 'pos-row' },
            node('small', { textContent: `Batch ${batch.number} · exp ${batch.expiry}` }),
            ...(batch.expired ? [node('span', { className: 'badge badge-danger', textContent: 'Expired' })] : [])));
    card.addEventListener('click', () => chooseBatch(batch));
    return card;
}

async function searchBatches() {
    batchRequest?.abort();
    const request = new AbortController();
    batchRequest = request;
    if (!batchResults.childElementCount) showBatchMessage('Loading…');
    try {
        const { data } = await readJson(await fetch(`${batchResults.dataset.url}?${new URLSearchParams({ q: batchSearch.value.trim() })}`, { headers: { Accept: 'application/json' }, signal: request.signal }));
        if (data.length) batchResults.replaceChildren(...data.map(batchCard));
        else showBatchMessage('No stock found for this medicine.');
    } catch (error) {
        if (error.name !== 'AbortError') showBatchMessage(error instanceof TypeError ? 'No connection to the server.' : error.message);
    }
}

function showBatchStep() {
    batchStep.hidden = false;
    removeForm.hidden = true;
    batchSearch.focus();
    searchBatches();
}

function chooseBatch(batch) {
    chosenBatch = batch;
    removeForm.reset();
    removeError.hidden = true;
    removeForm.elements.batch_id.value = batch.id;
    removeForm.querySelector('[data-chosen-medicine]').textContent = batch.medicine;
    removeForm.querySelector('[data-chosen-batch]').textContent = `Batch ${batch.number} · exp ${batch.expiry} · ${batch.stock} ${batch.base_unit} in stock`;
    removeField('unit').replaceChildren(...batch.units.map((unit) => new Option(unit.factor === 1 ? unit.name : `${unit.name} (${unit.factor})`, unit.factor)));
    // Only an expired batch can be written off as expired.
    removeField('reason').querySelector('[value="EXPIRED_WRITEOFF"]').disabled = !batch.expired;
    removeField('reason').value = batch.expired ? 'EXPIRED_WRITEOFF' : 'DAMAGE';
    batchStep.hidden = true;
    removeForm.hidden = false;
    updateRemoval();
    removeField('qty').focus();
}

/** The server counts in base units, so convert, check against the stock and show the result. */
function updateRemoval() {
    const quantity = Number(removeField('qty').value || 0) * Number(removeField('unit').value);
    const tooMany = quantity > chosenBatch.stock;
    const isOther = removeField('reason').value === 'OTHER';
    removeForm.elements.quantity.value = quantity;
    removeField('qty').setCustomValidity(tooMany ? `Only ${chosenBatch.stock} ${chosenBatch.base_unit} in this batch.` : '');
    removeField('notes').required = isOther;
    removeField('notes').placeholder = isOther ? 'Write the reason' : 'Optional';
    removeForm.querySelector('[data-notes-required]').hidden = !isOther;

    const summary = removeForm.querySelector('[data-remove-summary]');
    summary.classList.toggle('field-error', tooMany);
    if (quantity <= 0) summary.textContent = '';
    else if (tooMany) summary.textContent = `You entered ${quantity} ${chosenBatch.base_unit}, but this batch has only ${chosenBatch.stock}.`;
    else summary.textContent = `Stock: ${chosenBatch.stock} → ${chosenBatch.stock - quantity} ${chosenBatch.base_unit}. Loss: ${(quantity * Number(chosenBatch.cost)).toFixed(2)}.`;
}

document.querySelector('[data-remove-stock]').addEventListener('click', () => {
    batchSearch.value = '';
    batchResults.replaceChildren();
    removeDialog.showModal();
    showBatchStep();
});
removeForm.querySelector('[data-change-batch]').addEventListener('click', showBatchStep);
batchSearch.addEventListener('input', () => {
    clearTimeout(batchTimer);
    batchTimer = setTimeout(searchBatches, 200);
});
removeForm.addEventListener('input', updateRemoval);

removeForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = removeForm.querySelector('button[type="submit"]');
    button.disabled = true;
    removeError.hidden = true;
    try {
        await readJson(await fetch(removeForm.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(removeForm) }));
        window.location.reload();
    } catch (error) {
        removeError.textContent = error instanceof TypeError ? 'No connection to the server. Check the list before you try again.' : error.message;
        removeError.hidden = false;
        button.disabled = false;
    }
});
