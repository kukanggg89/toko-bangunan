import { prefersReducedMotion } from '../lib/motion';

export default function slidePill(Alpine) {
    Alpine.directive('slide-pill', (el, { modifiers }, { cleanup }) => {
        const pill = document.createElement('span');
        pill.setAttribute('aria-hidden', 'true');
        pill.className = modifiers.includes('dark') ? 'slide-pill slide-pill-dark' : 'slide-pill';
        el.classList.add('relative', 'isolate');
        el.prepend(pill);

        let placed = false;

        const move = () => {
            const active = el.querySelector('[aria-pressed="true"], [aria-current="true"]');
            pill.style.opacity = active ? '1' : '0';
            if (!active) return;

            const instant = !placed || prefersReducedMotion();
            if (instant) pill.style.transition = 'none';
            pill.style.width = `${active.offsetWidth}px`;
            pill.style.height = `${active.offsetHeight}px`;
            pill.style.borderRadius = getComputedStyle(active).borderRadius;
            pill.style.transform = `translate(${active.offsetLeft}px, ${active.offsetTop}px)`;
            if (instant) {
                pill.getBoundingClientRect();
                pill.style.transition = '';
            }
            placed = true;
        };

        const mutations = new MutationObserver(move);
        mutations.observe(el, { subtree: true, childList: true, attributes: true, attributeFilter: ['aria-pressed', 'aria-current'] });
        const resizes = new ResizeObserver(() => {
            placed = false;
            move();
        });
        resizes.observe(el);
        requestAnimationFrame(move);

        cleanup(() => {
            mutations.disconnect();
            resizes.disconnect();
            pill.remove();
        });
    });
}
