function bindStepper(stepper) {
    const input = stepper.querySelector('input[type="number"]');
    const decrement = stepper.querySelector('[data-stepper-dec]');
    const increment = stepper.querySelector('[data-stepper-inc]');
    if (!input || !decrement || !increment) return;

    const min = parseInt(input.getAttribute('min') || '1', 10);
    const max = () => parseInt(input.getAttribute('max') || '9999', 10);
    const clamp = (value) => Math.min(Math.max(Number.isNaN(value) ? min : value, min), max());
    const current = () => clamp(parseInt(input.value, 10));

    const sync = () => {
        decrement.disabled = current() <= min;
        increment.disabled = current() >= max();
    };

    const stepBy = (delta) => {
        const next = clamp(current() + delta);
        if (next === current()) return;
        input.value = String(next);
        input.dispatchEvent(new Event('change', { bubbles: true }));
    };

    decrement.addEventListener('click', () => stepBy(-1));
    increment.addEventListener('click', () => stepBy(1));
    input.addEventListener('change', () => {
        input.value = String(current());
        sync();
    });

    sync();
}

export function initQuantitySteppers() {
    document.querySelectorAll('[data-stepper]').forEach(bindStepper);
}
