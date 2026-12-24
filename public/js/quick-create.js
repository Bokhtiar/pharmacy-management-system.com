'use strict';

/* The "+" button next to a dropdown: add an option in a popup without leaving the form. */
let quickTarget = null;

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-quick-create]');
    if (!button) return;

    quickTarget = document.getElementById(button.dataset.target);
    const dialog = document.getElementById(`quick-${button.dataset.quickCreate}`);
    dialog.querySelector('form').reset();
    dialog.querySelector('[data-quick-error]').hidden = true;
    dialog.showModal();
    dialog.querySelector('.field input').focus();
});

/** Insert the option in alphabetical order, after the empty placeholder. */
function addOption(select, id, label) {
    const next = [...select.options].find((option) => option.value !== '' && option.text.localeCompare(label) > 0);
    select.add(new Option(label, id), next ?? null);
}

document.querySelectorAll('[data-quick-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const error = form.querySelector('[data-quick-error]');
        button.disabled = true;
        error.hidden = true;

        try {
            const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(form) });
            const json = await response.json().catch(() => ({}));
            if (!response.ok) {
                if (response.status === 419 || response.status === 401) throw new Error('Your session has expired. Reload the page and log in again.');
                throw new Error(json.errors ? Object.values(json.errors).flat().join(' ') : json.message || 'It could not be saved. Please try again.');
            }

            const { id, label } = json.data;
            document.querySelectorAll(`select[data-creatable="${form.dataset.quickForm}"]`).forEach((select) => addOption(select, id, label));
            quickTarget.value = String(id);
            quickTarget.dispatchEvent(new Event('change', { bubbles: true }));
            form.closest('dialog').close();
            quickTarget.focus();
        } catch (failure) {
            error.textContent = failure instanceof TypeError ? 'No connection to the server. Please try again.' : failure.message;
            error.hidden = false;
        } finally {
            button.disabled = false;
        }
    });
});
