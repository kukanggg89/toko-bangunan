import 'number-flow';
import { afterNextPaint } from '../lib/motion';

const PRESETS = {
    rupiah: { numberPrefix: 'Rp ', format: { notation: 'compact', maximumFractionDigits: 1 } },
    rupiahFull: { numberPrefix: 'Rp ', format: { maximumFractionDigits: 0 } },
    count: { format: { maximumFractionDigits: 0 } },
    percent: { numberSuffix: '%', format: { maximumFractionDigits: 0 } },
};

const EASE_OUT = 'cubic-bezier(0.22, 1, 0.36, 1)';

const FRAME_BUDGET_MS = 6;
const pending = new Set();
let scheduled = false;

function flushPending() {
    scheduled = false;
    const start = performance.now();

    for (const element of pending) {
        pending.delete(element);
        if (element.isConnected) element.flow.update(element.numericValue);
        if (performance.now() - start > FRAME_BUDGET_MS) break;
    }

    if (!pending.size) return;
    scheduled = true;
    requestAnimationFrame(flushPending);
}

function scheduleUpdate(element) {
    pending.add(element);
    if (scheduled) return;
    scheduled = true;
    afterNextPaint(flushPending);
}

class FlowNumber extends HTMLElement {
    static observedAttributes = ['value'];

    connectedCallback() {
        if (this.flow) return;

        this.flow = document.createElement('number-flow');
        Object.assign(this.flow, {
            locales: 'id-ID',
            animated: false,
            transformTiming: { duration: 500, easing: EASE_OUT },
            spinTiming: { duration: 550, easing: EASE_OUT },
            opacityTiming: { duration: 250, easing: 'ease-out' },
            ...PRESETS[this.getAttribute('preset') ?? 'count'],
        });
        this.attachShadow({ mode: 'open' }).append(this.flow);
        this.flow.update(this.numericValue);
        requestAnimationFrame(() => {
            this.flow.animated = true;
        });
    }

    attributeChangedCallback() {
        if (this.flow) scheduleUpdate(this);
    }

    set value(next) {
        this.setAttribute('value', next ?? 0);
    }

    get value() {
        return this.getAttribute('value');
    }

    get numericValue() {
        return Number(this.getAttribute('value')) || 0;
    }
}

if (!customElements.get('flow-number')) customElements.define('flow-number', FlowNumber);
