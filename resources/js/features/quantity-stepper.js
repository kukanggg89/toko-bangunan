export function initQuantitySteppers() {
    document.querySelectorAll('[data-stepper]').forEach((stepper) => {
        const input = stepper.querySelector('input[type="number"]');
        const dec = stepper.querySelector('[data-stepper-dec]');
        const inc = stepper.querySelector('[data-stepper-inc]');
        if (!input || !dec || !inc) return;

        const min = parseInt(input.getAttribute('min') || '1', 10);
        const readMax = () => parseInt(input.getAttribute('max') || '9999', 10);

        const sync = () => {
            const val = parseInt(input.value || String(min), 10);
            dec.disabled = val <= min;
            inc.disabled = val >= readMax();
        };

        dec.addEventListener('click', () => {
            const val = parseInt(input.value || String(min), 10);
            if (val > min) {
                input.value = String(val - 1);
                input.dispatchEvent(new Event('change', { bubbles: true }));
                sync();
            }
        });

        inc.addEventListener('click', () => {
            const val = parseInt(input.value || String(min), 10);
            if (val < readMax()) {
                input.value = String(val + 1);
                input.dispatchEvent(new Event('change', { bubbles: true }));
                sync();
            }
        });

        input.addEventListener('change', () => {
            let val = parseInt(input.value || String(min), 10);
            if (Number.isNaN(val) || val < min) val = min;
            if (val > readMax()) val = readMax();
            input.value = String(val);
            sync();
        });

        sync();
    });
}
