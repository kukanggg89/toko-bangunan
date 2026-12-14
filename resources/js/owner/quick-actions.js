import gsap from 'gsap';
import { prefersReducedMotion } from '../lib/motion';

export default () => {
    let timeline = null;

    return {
        open: false,

        init() {
            const items = this.$refs.menu.querySelectorAll('[data-quick-action]');

            timeline = gsap
                .timeline({ paused: true, defaults: { ease: 'expo.out' } })
                .set(this.$refs.menu, { visibility: 'visible' }, 0)
                .fromTo(this.$refs.backdrop, { autoAlpha: 0 }, { autoAlpha: 1, duration: 0.15, ease: 'power2.out' }, 0)
                .fromTo(this.$refs.icon, { rotate: 0 }, { rotate: 135, duration: 0.3 }, 0)
                .fromTo(
                    items,
                    { autoAlpha: 0, y: 10, scale: 0.96, transformOrigin: 'right center' },
                    { autoAlpha: 1, y: 0, scale: 1, duration: 0.24, stagger: 0.025 },
                    0,
                );
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        show() {
            this.open = true;
            if (prefersReducedMotion()) return timeline.progress(1);
            timeline.timeScale(1).play();
        },

        close(returnFocus = false) {
            if (!this.open) return;

            const focusWasInside = this.$root.contains(document.activeElement);
            this.open = false;
            prefersReducedMotion() ? timeline.progress(0) : timeline.timeScale(2.2).reverse();
            if (returnFocus && focusWasInside) this.$refs.trigger.focus();
        },

        closeWhenFocusLeaves(event) {
            if (event.relatedTarget && !this.$root.contains(event.relatedTarget)) this.close();
        },

        destroy() {
            timeline?.kill();
        },
    };
};
