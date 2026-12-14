const EDGE_TOLERANCE = 2;

function syncOverflow(row) {
    const maxScroll = row.scrollWidth - row.clientWidth;
    row.toggleAttribute('data-overflow-start', row.scrollLeft > EDGE_TOLERANCE);
    row.toggleAttribute('data-overflow-end', maxScroll - row.scrollLeft > EDGE_TOLERANCE);
}

export function initChipRowFades() {
    const rows = document.querySelectorAll('[data-chip-row]');
    if (rows.length === 0) return;

    const resizeObserver = new ResizeObserver((entries) => entries.forEach((entry) => syncOverflow(entry.target)));
    rows.forEach((row) => {
        row.addEventListener('scroll', () => syncOverflow(row), { passive: true });
        resizeObserver.observe(row);
        syncOverflow(row);
    });
}
