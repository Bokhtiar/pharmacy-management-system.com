'use strict';

/* "Select all" and per-group boxes. They only tick the real boxes and are not sent themselves. */
const rolesForm = document.querySelector('[data-roles-form]');
const permissionBoxes = [...rolesForm.querySelectorAll('[data-role]')];

function boxesFor(master) {
    const [role, group] = (master.dataset.checkAll ?? master.dataset.checkGroup).split(':');
    return permissionBoxes.filter((box) => box.dataset.role === role && (group === undefined || box.dataset.group === group));
}

function refreshMasters() {
    rolesForm.querySelectorAll('[data-check-all], [data-check-group]').forEach((master) => {
        const boxes = boxesFor(master);
        const ticked = boxes.filter((box) => box.checked).length;
        master.checked = ticked === boxes.length;
        master.indeterminate = ticked > 0 && ticked < boxes.length;
    });
}

rolesForm.addEventListener('change', (event) => {
    if (event.target.matches('[data-check-all], [data-check-group]')) {
        boxesFor(event.target).forEach((box) => { box.checked = event.target.checked; });
    }
    refreshMasters();
    rolesForm.querySelector('[data-roles-changed]').textContent = 'You have unsaved changes.';
});

refreshMasters();
window.addEventListener('pageshow', refreshMasters);
