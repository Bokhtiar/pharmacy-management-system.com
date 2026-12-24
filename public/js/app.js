'use strict';

// Ask before destructive forms, and block double submits.
document.addEventListener('submit', (event) => {
    const form = event.target;

    // Forms sent in the background handle their own buttons.
    if (event.defaultPrevented) return;

    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }

    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = true;
    });
});

// Re-enable buttons when a page is restored by the browser's Back button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = false;
    });
});

// Dialogs
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) document.getElementById(opener.dataset.openDialog).showModal();
    if (event.target.closest('[data-close-dialog]')) event.target.closest('dialog').close();
});
document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => dialog.showModal());
