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

    // Wait a moment: a button that is disabled right away does not send its own value.
    setTimeout(() => {
        form.querySelectorAll('button[type="submit"]').forEach((button) => {
            button.disabled = true;
        });
    });
});

// Re-enable buttons when a page is restored by the browser's Back button.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = false;
    });
});

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-open-sidebar]')) document.body.classList.add('sidebar-open');
    if (event.target.closest('[data-close-sidebar], .nav-link')) document.body.classList.remove('sidebar-open');

    const menuButton = event.target.closest('[data-user-menu]');
    const menuPanel = document.querySelector('[data-user-menu-panel]');
    if (!menuPanel) return;

    if (menuButton) {
        const open = menuPanel.hidden;
        menuPanel.hidden = !open;
        menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        return;
    }

    if (!event.target.closest('[data-user-menu-panel]')) {
        menuPanel.hidden = true;
        document.querySelector('[data-user-menu]')?.setAttribute('aria-expanded', 'false');
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;

    const menuPanel = document.querySelector('[data-user-menu-panel]');
    const menuButton = document.querySelector('[data-user-menu]');
    if (!menuPanel || menuPanel.hidden) return;

    menuPanel.hidden = true;
    menuButton?.setAttribute('aria-expanded', 'false');
    menuButton?.focus();
});

// Dialogs
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) document.getElementById(opener.dataset.openDialog).showModal();
    if (event.target.closest('[data-close-dialog]')) event.target.closest('dialog').close();
});
document.querySelectorAll('dialog[data-open-on-load]').forEach((dialog) => dialog.showModal());
