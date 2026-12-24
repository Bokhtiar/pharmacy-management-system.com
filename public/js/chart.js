'use strict';

document.querySelectorAll('[data-chart]').forEach((chart) => {
    const tip = chart.querySelector('[data-chart-tip]');
    const area = tip.parentElement;

    area.addEventListener('pointermove', (event) => {
        const mark = event.target.closest('[data-tip]');
        tip.hidden = !mark;
        if (!mark) return;
        const bounds = area.getBoundingClientRect();
        tip.textContent = mark.dataset.tip;
        tip.style.left = `${Math.min(Math.max(event.clientX - bounds.left, 70), bounds.width - 70)}px`;
        tip.style.top = `${event.clientY - bounds.top - 12}px`;
    });
    area.addEventListener('pointerleave', () => { tip.hidden = true; });
});
