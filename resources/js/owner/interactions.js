import autoAnimate from '@formkit/auto-animate';
import { computePosition, flip, offset, shift } from '@floating-ui/dom';

const SHORT_DATE = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' });
const ELAPSED_STEPS = [
    [86400, 'hari'],
    [3600, 'jam'],
    [60, 'mnt'],
];

function describeSince(date) {
    const seconds = Math.floor((Date.now() - date.getTime()) / 1000);
    const [size, unit] = ELAPSED_STEPS.find(([step]) => seconds >= step) ?? [];
    if (!size) return 'baru saja';

    const amount = Math.floor(seconds / size);
    if (unit === 'hari' && amount >= 7) return SHORT_DATE.format(date);
    if (unit === 'hari' && amount === 1) return 'kemarin';

    return `${amount} ${unit} lalu`;
}

let tooltip = null;

function tooltipElement() {
    if (tooltip) return tooltip;

    tooltip = document.createElement('div');
    tooltip.id = 'owner-tooltip';
    tooltip.setAttribute('role', 'tooltip');
    tooltip.className = 'owner-tooltip';
    document.body.append(tooltip);

    return tooltip;
}

async function placeTooltip(anchor, text) {
    const element = tooltipElement();
    element.textContent = text;
    element.dataset.open = '';
    anchor.setAttribute('aria-describedby', element.id);

    const { x, y } = await computePosition(anchor, element, {
        strategy: 'fixed',
        placement: 'top',
        middleware: [offset(8), flip(), shift({ padding: 8 })],
    });
    Object.assign(element.style, { left: `${x}px`, top: `${y}px` });
}

function hideTooltip(anchor) {
    if (!tooltip) return;
    delete tooltip.dataset.open;
    anchor.removeAttribute('aria-describedby');
}

export default function ownerInteractions(Alpine) {
    Alpine.directive('tooltip', (el, _, { cleanup }) => {
        const show = () => el.dataset.tooltip && placeTooltip(el, el.dataset.tooltip);
        const hide = () => hideTooltip(el);
        const events = [['pointerenter', show], ['focus', show], ['pointerleave', hide], ['blur', hide], ['pointerdown', hide]];

        events.forEach(([name, handler]) => el.addEventListener(name, handler));
        cleanup(() => {
            hide();
            events.forEach(([name, handler]) => el.removeEventListener(name, handler));
        });
    });

    Alpine.directive('auto-animate', (el) => {
        autoAnimate(el, { duration: 260, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', disrespectUserMotionPreference: false });
    });

    Alpine.directive('relative-time', (el, _, { cleanup }) => {
        const refresh = () => {
            el.textContent = describeSince(new Date(el.getAttribute('datetime')));
        };
        refresh();
        const timer = setInterval(refresh, 30000);
        cleanup(() => clearInterval(timer));
    });

    Alpine.data('sparkline', () => ({
        active: null,

        get points() {
            return JSON.parse(this.$root.dataset.points);
        },

        get activePoint() {
            return this.active === null ? null : this.points[this.active];
        },

        track(event) {
            const bounds = this.$el.getBoundingClientRect();
            const ratio = Math.min(Math.max((event.clientX - bounds.left) / bounds.width, 0), 1);
            this.active = Math.round(ratio * (this.points.length - 1));
        },
    }));
}
