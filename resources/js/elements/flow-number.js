import 'number-flow';

const PRESETS = {
    rupiah: { numberPrefix: 'Rp ', format: { notation: 'compact', maximumFractionDigits: 1 } },
    rupiahFull: { numberPrefix: 'Rp ', format: { maximumFractionDigits: 0 } },
    count: { format: { maximumFractionDigits: 0 } },
    percent: { numberSuffix: '%', format: { maximumFractionDigits: 0 } },
};

const EASE_OUT = 'cubic-bezier(0.22, 1, 0.36, 1)';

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
        this.flow?.update(this.numericValue);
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
