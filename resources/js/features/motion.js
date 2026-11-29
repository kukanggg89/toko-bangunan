import gsap from 'gsap';
import { prefersReducedMotion } from '../lib/motion';

const visibleRevealItems = (group) => Array.from(group.querySelectorAll('[data-reveal-item]')).filter((item) => !item.classList.contains('hidden'));

export function initMotion() {
    if (prefersReducedMotion()) return;

    if (document.querySelector('[data-hero-title]')) {
        const heroTimeline = gsap.timeline({ defaults: { ease: 'power2.out' } });
        heroTimeline
            .from('[data-hero-title]', { y: 8, duration: 0.32, clearProps: 'all' })
            .from('[data-hero-visual]', { y: 10, duration: 0.34, clearProps: 'all' }, '<0.06')
            .from('[data-hero-stat]', { y: 6, duration: 0.28, stagger: 0.04, clearProps: 'all' }, '<0.06')
            .from('[data-hero-brands]', { y: 6, duration: 0.28, clearProps: 'all' }, '<0.06');
    }

    const groups = Array.from(document.querySelectorAll('[data-reveal-group]'));
    if (groups.length === 0 || !('IntersectionObserver' in window)) return;

    const presets = {
        up: { y: 14, opacity: 0 },
        left: { x: -16, opacity: 0 },
        right: { x: 16, opacity: 0 },
        scale: { y: 12, scale: 0.985, opacity: 0 },
    };

    groups.forEach((group) => {
        const items = visibleRevealItems(group);
        items.forEach((item) => {
            const type = item.dataset.revealItem || 'up';
            gsap.set(item, presets[type] || presets.up);
        });
    });

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const group = entry.target;
                observer.unobserve(group);
                const items = visibleRevealItems(group);
                if (items.length === 0) return;
                gsap.to(items, {
                    x: 0,
                    y: 0,
                    scale: 1,
                    opacity: 1,
                    duration: 0.32,
                    stagger: 0.04,
                    ease: 'power2.out',
                    clearProps: 'all',
                });
            });
        },
        { threshold: 0, rootMargin: '0px 0px 15% 0px' },
    );

    groups.forEach((group) => observer.observe(group));
}
