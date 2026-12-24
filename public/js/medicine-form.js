'use strict';

const fieldset = document.querySelector('[data-units]');
const body = fieldset.querySelector('tbody');
const summary = fieldset.querySelector('[data-unit-summary]');
let nextKey = Number(fieldset.dataset.next);

function updateSummary() {
    const units = [...body.rows]
        .map((row) => ({
            name: row.querySelector('[data-unit-name]').value.trim(),
            factor: Number(row.querySelector('[data-unit-factor]').value),
        }))
        .filter((unit) => unit.name && unit.factor > 0)
        .sort((a, b) => b.factor - a.factor);

    const largest = units[0]?.factor;
    summary.textContent = units
        .map((unit) => `${Number((largest / unit.factor).toFixed(2))} ${unit.name}`)
        .join(' = ');
}

fieldset.addEventListener('click', (event) => {
    if (event.target.matches('[data-add-unit]')) {
        const html = fieldset.querySelector('template').innerHTML.replaceAll('__KEY__', String(nextKey++));
        body.insertAdjacentHTML('beforeend', html);
        body.lastElementChild.querySelector('[data-unit-name]').focus();
    }

    if (event.target.matches('[data-remove-unit]') && body.rows.length > 1) {
        event.target.closest('tr').remove();
        updateSummary();
    }
});

fieldset.addEventListener('input', updateSummary);
updateSummary();
