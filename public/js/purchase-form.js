'use strict';

// A preview only: the server calculates the totals that are saved.
const form = document.querySelector('[data-purchase-form]');
const number = (field) => Number(field?.value || 0);

function updateTotals() {
    let subtotal = 0;
    form.querySelectorAll('[data-line-body] tr').forEach((row) => {
        const value = (name) => number(row.querySelector(`[data-field="${name}"]`));
        const total = value('qty_in_unit') * value('purchase_price_per_unit') - value('discount_amount') + value('tax_amount');
        row.querySelector('[data-line-total]').textContent = total.toFixed(2);
        subtotal += total;
    });

    const grandTotal = subtotal - number(form.elements.discount_amount) + number(form.elements.tax_amount);
    form.querySelector('[data-subtotal]').textContent = subtotal.toFixed(2);
    form.querySelector('[data-grand-total]').textContent = grandTotal.toFixed(2);
    form.querySelector('[data-due]').textContent = (form.querySelector('input[type=checkbox][name=pay_full]').checked ? 0 : grandTotal - number(form.elements.paid_amount)).toFixed(2);
}

form.addEventListener('input', updateTotals);
form.addEventListener('lines:changed', updateTotals);
document.addEventListener('DOMContentLoaded', updateTotals);
