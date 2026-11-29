const ERROR_CLASS = 'mt-1.5 text-xs font-medium text-danger';

function fieldLabel(field) {
    const label = field.id ? document.querySelector(`label[for="${field.id}"]`) : null;
    const text = label?.firstChild?.textContent?.trim() || field.getAttribute('aria-label') || field.name;
    return text
        .replace(/\s*\(opsional\)\s*$/i, '')
        .split(' ')
        .map((word, index) => (index > 0 && /^[A-Z][a-z]+$/.test(word) ? word.toLowerCase() : word))
        .join(' ');
}

function inSentence(label) {
    return /^[A-Z][a-z]/.test(label) ? label.charAt(0).toLowerCase() + label.slice(1) : label;
}

function messageFor(field) {
    const { validity } = field;
    const label = fieldLabel(field);

    if (validity.valueMissing) {
        if (field.type === 'checkbox') return 'Centang dulu untuk melanjutkan.';
        if (field.type === 'file') return 'Pilih file dulu.';
        if (field.type === 'radio' || field.tagName === 'SELECT') return `Pilih ${inSentence(label)} dulu.`;
        return `${label} wajib diisi.`;
    }
    if (validity.typeMismatch && field.type === 'email') return 'Format email belum benar. Contoh: nama@email.com';
    if (validity.typeMismatch) return `Format ${inSentence(label)} belum benar.`;
    if (validity.tooShort) return `${label} minimal ${field.minLength} karakter.`;
    if (validity.tooLong) return `${label} maksimal ${field.maxLength} karakter.`;
    if (validity.rangeUnderflow) return `Minimal ${field.min}.`;
    if (validity.rangeOverflow) return `Maksimal ${field.max}.`;
    if (validity.stepMismatch || validity.badInput) return 'Masukkan angka bulat.';
    if (validity.patternMismatch) return field.dataset.patternMessage || `Format ${inSentence(label)} belum benar.`;
    return field.validationMessage;
}

function errorElement(field) {
    const existing = field.form?.querySelector(`[data-error-for="${field.name}"]`);
    if (existing) return existing;

    const element = document.createElement('p');
    element.className = ERROR_CLASS;
    element.dataset.errorFor = field.name;
    element.id = `${field.name}-error`;
    const anchor = field.closest('[data-field]') || field.closest('label') || field;
    anchor.insertAdjacentElement(anchor === field ? 'afterend' : 'beforeend', element);
    return element;
}

function groupOf(field) {
    return field.type === 'radio' && field.form ? [...field.form.querySelectorAll(`input[type="radio"][name="${field.name}"]`)] : [field];
}

function showError(field) {
    const element = errorElement(field);
    element.textContent = messageFor(field);
    element.hidden = false;
    groupOf(field).forEach((item) => {
        item.setAttribute('aria-invalid', 'true');
        item.setAttribute('aria-describedby', element.id);
    });
}

function clearError(field) {
    if (field.getAttribute('aria-invalid') !== 'true' || !field.checkValidity()) return;
    const element = field.form?.querySelector(`[data-error-for="${field.name}"]`);
    if (element) {
        element.textContent = '';
        element.hidden = true;
    }
    groupOf(field).forEach((item) => item.removeAttribute('aria-invalid'));
}

export function initFormValidation() {
    let firstInvalid = null;

    document.addEventListener('invalid', (event) => {
        const field = event.target;
        event.preventDefault();
        showError(field);

        if (!firstInvalid) {
            firstInvalid = field;
            queueMicrotask(() => {
                const target = firstInvalid.closest('[data-field]')?.querySelector('button, input:not(.sr-only), textarea') || firstInvalid;
                target.focus({ preventScroll: true });
                target.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
                firstInvalid = null;
            });
        }
    }, true);

    ['input', 'change'].forEach((type) => {
        document.addEventListener(type, (event) => {
            if (event.target.matches?.('input, select, textarea')) clearError(event.target);
        });
    });
}
