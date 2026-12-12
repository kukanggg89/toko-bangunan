import './flow-number';
import accordion from './accordion';
import { initChipRowFades } from './chip-row';
import confirmDialog from './confirm-dialog';
import customSelect from './custom-select';
import { releasePointerFocusOnLeave } from './focus';
import { initCopyButtons, initDoubleSubmitGuard } from './forms';
import { initQuantitySteppers } from './quantity-stepper';
import { initReveal } from './reveal';
import slidePill from './slide-pill';
import { initToasts } from './toast';
import { initFormValidation } from './validation';

export function registerUi(Alpine) {
    Alpine.plugin(slidePill);
    Alpine.data('accordion', accordion);
    Alpine.data('confirmDialog', confirmDialog);
    Alpine.data('customSelect', customSelect);
}

export function initUi() {
    releasePointerFocusOnLeave();
    document.addEventListener('DOMContentLoaded', () => {
        initReveal();
        initToasts();
        initFormValidation();
        initQuantitySteppers();
        initChipRowFades();
        initDoubleSubmitGuard();
        initCopyButtons();
    });
}
