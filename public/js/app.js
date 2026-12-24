'use strict';

// Ask before destructive forms, and block double submits.
document.addEventListener('submit', (event) => {
    const form = event.target;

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
