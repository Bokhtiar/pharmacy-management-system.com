'use strict';

document.querySelectorAll('[data-line-items]').forEach((root) => {
    const input = root.querySelector('[data-picker-input]');
    const results = root.querySelector('[data-picker-results]');
    const body = root.querySelector('[data-line-body]');
    const template = root.querySelector('[data-line-template]');
    const empty = root.querySelector('[data-line-empty]');
    const defaultFlag = root.dataset.mode === 'sale' ? 'default_sale' : 'default_purchase';
    let nextKey = 0;
    let timer;
    let request;

    function addLine(medicine, values = {}) {
        const row = template.content.cloneNode(true).querySelector('tr');
        const key = nextKey++;

        row.querySelector('[data-line-label]').textContent = medicine.label;
        const unitSelect = row.querySelector('[data-field="unit_id"]');
        medicine.units.forEach((unit) => {
            const option = new Option(`${unit.name} (${unit.factor})`, unit.id);
            option.selected = unit[defaultFlag];
            unitSelect.add(option);
        });

        row.querySelectorAll('[data-field]').forEach((field) => {
            const name = field.dataset.field;
            field.name = `lines[${key}][${name}]`;
            if (values[name] !== undefined && values[name] !== null) field.value = values[name];
        });
        row.querySelector('[data-field="medicine_id"]').value = medicine.id;
        suggestPrices(row, medicine);

        body.append(row);
        refresh();
        return row;
    }

    /** Fill in the last buying price and MRP for the chosen unit, until the user types a price. */
    function suggestPrices(row, medicine) {
        const unitSelect = row.querySelector('[data-field="unit_id"]');
        const fields = { price: row.querySelector('[data-field="purchase_price_per_unit"]'), mrp: row.querySelector('[data-field="mrp_per_unit"]') };
        if (!medicine.last || !fields.price) return;

        const fill = () => {
            const { factor } = medicine.units.find((unit) => unit.id === Number(unitSelect.value));
            Object.entries(fields).forEach(([name, field]) => {
                if (field.dataset.typed === undefined) field.value = (medicine.last[name] * factor).toFixed(2);
            });
        };
        Object.values(fields).forEach((field) => {
            if (field.value !== '') field.dataset.typed = '';
            field.addEventListener('input', () => { field.dataset.typed = ''; });
        });
        unitSelect.addEventListener('change', () => { fill(); refresh(); });
        fill();
    }

    function refresh() {
        empty.hidden = body.rows.length > 0;
        root.dispatchEvent(new Event('lines:changed', { bubbles: true }));
    }

    function showMessage(text) {
        const item = document.createElement('li');
        item.className = 'muted';
        item.textContent = text;
        results.replaceChildren(item);
        results.hidden = false;
    }

    async function search() {
        const term = input.value.trim();
        request?.abort();
        if (!term) {
            results.hidden = true;
            return;
        }

        request = new AbortController();
        showMessage('Searching…');
        try {
            const url = new URL(root.dataset.searchUrl);
            url.searchParams.set('q', term);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: request.signal });
            if (!response.ok) throw new Error(String(response.status));
            const { data } = await response.json();
            if (data.length === 0) {
                showMessage('No medicine found.');
                return;
            }

            results.replaceChildren(...data.map((medicine) => {
                const item = document.createElement('li');
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = `${medicine.label} – ${medicine.generic_name} (${medicine.manufacturer})`;
                button.addEventListener('click', () => {
                    const row = addLine(medicine);
                    input.value = '';
                    results.hidden = true;
                    row.querySelector('input:not([type=hidden])').focus();
                });
                item.append(button);
                return item;
            }));
        } catch (error) {
            if (error.name !== 'AbortError') showMessage('Search failed. Check your connection and try again.');
        }
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            results.querySelector('button')?.click();
        } else if (event.key === 'ArrowDown') {
            event.preventDefault();
            results.querySelector('button')?.focus();
        } else if (event.key === 'Escape') {
            results.hidden = true;
        }
    });
    body.addEventListener('click', (event) => {
        if (event.target.matches('[data-line-remove]')) {
            event.target.closest('tr').remove();
            refresh();
        }
    });
    body.addEventListener('input', refresh);

    JSON.parse(root.querySelector('[data-line-initial]').textContent).forEach((line) => addLine(line.medicine, line));
    refresh();
});
