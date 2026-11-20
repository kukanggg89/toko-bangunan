import Alpine from 'alpinejs';
import gsap from 'gsap';

function getCsrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function formatRupiah(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
}

function updateCartBadges(count) {
    document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
        badge.textContent = String(count);
        badge.classList.toggle('hidden', count <= 0);
        badge.classList.toggle('inline-flex', count > 0);
    });
    document.querySelectorAll('[data-cart-badge-text]').forEach((el) => {
        el.textContent = String(count);
    });
}

function showToast(message, type = 'success') {
    const root = document.getElementById('toast-root');
    if (!root) return;

    root.querySelectorAll('[data-toast-dynamic]').forEach((el) => el.remove());

    const isError = type === 'error';
    const wrapper = document.createElement('div');
    wrapper.setAttribute('data-toast', '');
    wrapper.setAttribute('data-toast-dynamic', 'true');
    wrapper.setAttribute('role', isError ? 'alert' : 'status');
    wrapper.className = isError
        ? 'toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-[#991B1B] px-4 py-3.5 text-sm text-white shadow-[0_12px_32px_rgba(153,27,27,0.28)]'
        : 'toast-enter pointer-events-auto flex items-center gap-3 rounded-2xl bg-ink px-4 py-3.5 text-sm text-white shadow-[0_12px_32px_rgba(24,24,27,0.22)]';

    const iconWrap = document.createElement('span');
    iconWrap.className = isError
        ? 'flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white/15 text-white'
        : 'flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#166534] text-white';
    iconWrap.innerHTML = isError
        ? '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.5"/></svg>'
        : '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';

    const text = document.createElement('p');
    text.className = 'flex-1 font-medium leading-snug';
    text.textContent = message;

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.className = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[#A1A1AA] hover:bg-white/10 hover:text-white';
    closeBtn.innerHTML = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>';

    const dismiss = () => {
        wrapper.style.opacity = '0';
        wrapper.style.transform = 'translateY(8px)';
        wrapper.style.transition = 'opacity 180ms ease, transform 180ms ease';
        window.setTimeout(() => wrapper.remove(), 200);
    };

    closeBtn.addEventListener('click', dismiss);
    wrapper.append(iconWrap, text, closeBtn);
    root.appendChild(wrapper);
    window.setTimeout(dismiss, isError ? 4600 : 3000);
}

Alpine.data('headerNav', () => ({
    searchOpen: false,
    drawerOpen: false,
    accountOpen: false,

    toggleSearch() {
        this.searchOpen = !this.searchOpen;
        if (this.searchOpen) {
            this.$nextTick(() => this.$refs.searchInput?.focus());
        }
    },

    closeSearch() {
        this.searchOpen = false;
    },

    openDrawer() {
        this.drawerOpen = true;
        document.body.style.overflow = 'hidden';
    },

    closeDrawer() {
        this.drawerOpen = false;
        document.body.style.overflow = '';
    },

    toggleAccount() {
        this.accountOpen = !this.accountOpen;
    },

    closeAll() {
        if (this.drawerOpen) this.closeDrawer();
        this.searchOpen = false;
        this.accountOpen = false;
    },
}));

Alpine.data('customSelect', (initialValue = '', initialLabel = 'Pilih opsi', autoSubmit = false) => ({
    open: false,
    value: String(initialValue ?? ''),
    label: initialLabel,

    init() {
        this.$refs.native?.addEventListener('sync-custom', () => this.syncFromNative());
    },

    syncFromNative() {
        const native = this.$refs.native;
        if (!native) return;
        this.value = native.value;
        const opt = Array.from(native.options).find((o) => o.value === this.value);
        this.label = opt ? opt.textContent.trim() : initialLabel;
    },

    choose(val, lbl) {
        this.value = String(val);
        this.label = lbl;
        this.open = false;
        const native = this.$refs.native;
        if (!native) return;
        native.value = this.value;
        native.dispatchEvent(new Event('change', { bubbles: true }));
        if (autoSubmit && native.form) {
            native.form.submit();
        }
    },
}));

Alpine.data('homeCatalog', (maxItems = 6) => ({
    activeCategory: 'all',
    visibleCount: maxItems,

    selectCategory(slug) {
        this.activeCategory = slug;
        const cards = Array.from(this.$root.querySelectorAll('[data-product-category]'));
        let shown = 0;

        cards.forEach((card) => {
            const match = slug === 'all' || card.getAttribute('data-product-category') === slug;
            const visible = match && shown < maxItems;
            card.classList.toggle('hidden', !visible);
            if (visible) {
                shown++;
                card.style.opacity = '';
                card.style.transform = '';
                card.classList.remove('filter-enter');
                void card.offsetWidth;
                card.classList.add('filter-enter');
            }
        });

        this.visibleCount = shown;
    },
}));

Alpine.data('materialCalculator', () => ({
    activeKey: 'granit',
    area: 20,
    presets: {
        granit: { name: 'Granit Lantai Abu Matte 60 x 60 cm', unit: 'dus', price: 168000, perSqm: 1 / 1.44, slug: '/produk/granit-lantai-60x60-matte', note: '1 dus mencakup 1,44 m2 (termasuk cadangan potong 10%).', factor: 1.1 },
        hebel: { name: 'Bata Ringan Hebel 10 x 20 x 60 cm', unit: 'buah', price: 9000, perSqm: 8.33, slug: '/produk/bata-ringan-hebel-10cm', note: 'Estimasi 8,3 buah per m2 dinding + 5% cadangan.', factor: 1.05 },
        cat: { name: 'Cat Tembok Interior Matte Putih 5 kg', unit: 'kaleng', price: 145000, perSqm: 2 / 55, slug: '/produk/cat-tembok-interior-5kg', note: 'Estimasi 2 lapis pengecatan, daya sebar ~55 m2/kaleng per lapis.', factor: 1.0 },
        semen: { name: 'Semen Portland Komposit 50 kg', unit: 'sak', price: 65000, perSqm: 0.25, slug: '/produk/semen-portland-50kg', note: 'Estimasi plesteran dinding tebal 1,5 cm (± 1 sak per 4 m2).', factor: 1.0 },
    },

    get preset() {
        return this.presets[this.activeKey];
    },

    get units() {
        const val = Math.max(1, Number(this.area) || 1);
        return Math.max(1, Math.ceil(val * this.preset.perSqm * this.preset.factor));
    },

    get formattedQty() {
        return `${this.units} ${this.preset.unit}`;
    },

    get formattedCost() {
        return formatRupiah(this.units * this.preset.price);
    },
}));

Alpine.data('faqAccordion', (initial = null) => ({
    openIndex: initial,

    toggle(index) {
        this.openIndex = this.openIndex === index ? null : index;
    },

    isOpen(index) {
        return this.openIndex === index;
    },
}));

Alpine.data('cancelModal', () => ({
    open: false,

    show() {
        this.open = true;
        document.body.style.overflow = 'hidden';
    },

    hide() {
        this.open = false;
        document.body.style.overflow = '';
    },
}));

function initMotion() {
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', (event) => {
            const hash = anchor.getAttribute('href');
            if (!hash || hash === '#') return;
            const target = document.querySelector(hash);
            if (!target) return;
            event.preventDefault();
            const top = target.getBoundingClientRect().top + window.scrollY - 88;
            window.scrollTo({ top: Math.max(0, top), behavior: prefersReduced ? 'auto' : 'smooth' });
        });
    });

    if (prefersReduced) return;

    if (document.querySelector('[data-hero-title]')) {
        const heroTl = gsap.timeline({ defaults: { ease: 'power2.out' } });
        heroTl
            .from('[data-hero-title]', { y: 12, opacity: 0, duration: 0.42, clearProps: 'all' })
            .from('[data-hero-visual]', { y: 14, opacity: 0, duration: 0.46, clearProps: 'all' }, '-=0.26')
            .from('[data-hero-spot]', { y: 12, opacity: 0, duration: 0.42, stagger: 0.06, clearProps: 'all' }, '-=0.3')
            .from('[data-hero-stat]', { y: 10, opacity: 0, duration: 0.4, stagger: 0.06, clearProps: 'all' }, '-=0.26');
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
        const items = Array.from(group.querySelectorAll('[data-reveal-item]')).filter(
            (el) => !el.classList.contains('hidden'),
        );
        items.forEach((el) => {
            const type = el.getAttribute('data-reveal-item') || 'up';
            gsap.set(el, presets[type] || presets.up);
        });
    });

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const group = entry.target;
                observer.unobserve(group);
                const items = Array.from(group.querySelectorAll('[data-reveal-item]')).filter(
                    (el) => !el.classList.contains('hidden'),
                );
                if (items.length === 0) return;
                gsap.to(items, {
                    x: 0,
                    y: 0,
                    scale: 1,
                    opacity: 1,
                    duration: 0.44,
                    stagger: 0.05,
                    ease: 'power2.out',
                    clearProps: 'all',
                });
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -20px 0px' },
    );

    groups.forEach((group) => observer.observe(group));
}

function initToasts() {
    document.querySelectorAll('[data-toast]').forEach((toast) => {
        const dismiss = () => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(8px)';
            toast.style.transition = 'opacity 180ms ease, transform 180ms ease';
            window.setTimeout(() => toast.remove(), 200);
        };

        const closeBtn = toast.querySelector('[data-toast-close]');
        if (closeBtn) closeBtn.addEventListener('click', dismiss);

        const autoMs = parseInt(toast.getAttribute('data-toast-ms') || '3200', 10);
        if (autoMs > 0) window.setTimeout(dismiss, autoMs);
    });
}

function initQtySteppers() {
    document.querySelectorAll('[data-stepper]').forEach((stepper) => {
        const input = stepper.querySelector('input[type="number"]');
        const dec = stepper.querySelector('[data-stepper-dec]');
        const inc = stepper.querySelector('[data-stepper-inc]');
        if (!input || !dec || !inc) return;

        const min = parseInt(input.getAttribute('min') || '1', 10);
        const max = parseInt(input.getAttribute('max') || '9999', 10);

        const sync = () => {
            const val = parseInt(input.value || String(min), 10);
            dec.disabled = val <= min;
            inc.disabled = val >= max;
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
            if (val < max) {
                input.value = String(val + 1);
                input.dispatchEvent(new Event('change', { bubbles: true }));
                sync();
            }
        });

        input.addEventListener('change', () => {
            let val = parseInt(input.value || String(min), 10);
            if (Number.isNaN(val) || val < min) val = min;
            if (val > max) val = max;
            input.value = String(val);
            sync();
        });

        sync();
    });
}

function initAjaxAddToCart() {
    document.querySelectorAll('form[data-ajax-cart-add]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const btn = form.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;

            try {
                const formData = new FormData(form);
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': getCsrfToken(),
                    },
                    body: formData,
                });

                const payload = await response.json().catch(() => ({}));
                if (response.status === 401 && payload.redirect) {
                    window.location.href = payload.redirect;
                    return;
                }

                if (!response.ok || !payload.ok) {
                    showToast(payload.message || 'Gagal menambahkan ke keranjang.', 'error');
                    return;
                }

                if (typeof payload.cart_count === 'number') {
                    updateCartBadges(payload.cart_count);
                }
                showToast(payload.message || 'Berhasil ditambahkan ke keranjang.', 'success');
            } catch {
                form.submit();
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    });
}

function initCartAutoUpdate() {
    document.querySelectorAll('[data-cart-auto-form]').forEach((form) => {
        const input = form.querySelector('input[name="quantity"]');
        const row = form.closest('[data-cart-row]');
        const lineSubtotalEl = row?.querySelector('[data-line-subtotal]');
        if (!input) return;

        let timer = null;
        let lastConfirmed = input.value;

        input.addEventListener('change', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(async () => {
                const qty = parseInt(input.value || '1', 10);
                try {
                    const formData = new FormData(form);
                    formData.set('quantity', String(qty));
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': getCsrfToken(),
                        },
                        body: formData,
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok || !payload.ok) {
                        input.value = lastConfirmed;
                        showToast(payload.message || 'Stok tidak mencukupi.', 'error');
                        return;
                    }

                    lastConfirmed = String(payload.quantity);
                    if (lineSubtotalEl && typeof payload.line_subtotal === 'number') {
                        lineSubtotalEl.textContent = formatRupiah(payload.line_subtotal);
                    }
                    if (typeof payload.subtotal === 'number') {
                        document.querySelectorAll('[data-cart-subtotal]').forEach((el) => {
                            el.textContent = formatRupiah(payload.subtotal);
                        });
                    }
                    if (typeof payload.cart_count === 'number') {
                        updateCartBadges(payload.cart_count);
                    }
                } catch {
                    form.submit();
                }
            }, 180);
        });
    });
}

function initCheckoutZoneCalculator() {
    const zoneSelect = document.querySelector('[data-zone-select]');
    const subtotalEl = document.querySelector('[data-checkout-subtotal]');
    const shippingEl = document.querySelector('[data-checkout-shipping]');
    const totalEl = document.querySelector('[data-checkout-total]');
    const etaEl = document.querySelector('[data-checkout-eta]');
    if (!zoneSelect || !subtotalEl || !shippingEl || !totalEl) return;

    const subtotal = parseInt(subtotalEl.getAttribute('data-checkout-subtotal') || '0', 10);

    const updateTotals = () => {
        const option = zoneSelect.options[zoneSelect.selectedIndex];
        const fee = parseInt(option?.getAttribute('data-fee') || '0', 10);
        const days = option?.getAttribute('data-days') || '';
        shippingEl.textContent = option && option.value ? formatRupiah(fee) : 'Pilih zona dulu';
        totalEl.textContent = formatRupiah(subtotal + (option && option.value ? fee : 0));
        if (etaEl) {
            etaEl.textContent = days ? `Estimasi kirim ${days} hari kerja` : 'Pilih zona untuk melihat estimasi';
        }
    };

    zoneSelect.addEventListener('change', updateTotals);
    updateTotals();

    const savedRadios = document.querySelectorAll('input[name="saved_address_id"]');
    if (savedRadios.length > 0) {
        const fields = {
            recipient_name: document.querySelector('input[name="recipient_name"]'),
            recipient_phone: document.querySelector('input[name="recipient_phone"]'),
            street: document.querySelector('textarea[name="street"]'),
            address_notes: document.querySelector('input[name="address_notes"]'),
        };

        savedRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                if (radio.value === 'new') {
                    if (fields.recipient_name) fields.recipient_name.value = '';
                    if (fields.recipient_phone) fields.recipient_phone.value = '';
                    if (fields.street) fields.street.value = '';
                    if (fields.address_notes) fields.address_notes.value = '';
                    zoneSelect.value = '';
                    zoneSelect.dispatchEvent(new Event('sync-custom'));
                    updateTotals();
                    return;
                }
                if (fields.recipient_name) fields.recipient_name.value = radio.dataset.recipient || '';
                if (fields.recipient_phone) fields.recipient_phone.value = radio.dataset.phone || '';
                if (fields.street) fields.street.value = radio.dataset.street || '';
                if (fields.address_notes) fields.address_notes.value = radio.dataset.notes || '';
                if (radio.dataset.zoneId) {
                    zoneSelect.value = radio.dataset.zoneId;
                    zoneSelect.dispatchEvent(new Event('sync-custom'));
                    updateTotals();
                }
            });
        });
    }
}

function initAntiDoubleSubmit() {
    document.querySelectorAll('form[data-prevent-double]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (!btn) return;
            btn.disabled = true;
            const loadingText = btn.getAttribute('data-loading-text') || 'Memproses...';
            btn.textContent = loadingText;
        });
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        button.addEventListener('click', async () => {
            const value = button.getAttribute('data-copy-text') || '';
            if (!value) return;
            try {
                await navigator.clipboard.writeText(value);
                const original = button.textContent;
                button.textContent = 'Tersalin';
                window.setTimeout(() => {
                    button.textContent = original;
                }, 1600);
            } catch {
                button.textContent = 'Gagal salin';
            }
        });
    });
}

function initPaymentProofPreview() {
    const input = document.querySelector('[data-proof-input]');
    const previewWrap = document.querySelector('[data-proof-preview-wrap]');
    const previewImg = document.querySelector('[data-proof-preview-img]');
    const previewName = document.querySelector('[data-proof-preview-name]');
    if (!input || !previewWrap || !previewImg) return;

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) {
            previewWrap.classList.add('hidden');
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            previewImg.src = String(e.target?.result || '');
            if (previewName) previewName.textContent = `${file.name} (${Math.round(file.size / 1024)} KB)`;
            previewWrap.classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });
}

function initPaymentCountdowns() {
    document.querySelectorAll('[data-countdown-iso]').forEach((el) => {
        const deadline = Date.parse(el.getAttribute('data-countdown-iso') || '');
        if (Number.isNaN(deadline)) return;

        const render = () => {
            const diff = Math.max(0, deadline - Date.now());
            if (diff === 0) {
                el.textContent = 'Waktu habis';
                return;
            }
            const hours = Math.floor(diff / 3600000);
            const mins = Math.floor((diff % 3600000) / 60000);
            const secs = Math.floor((diff % 60000) / 1000);
            const pad = (n) => String(n).padStart(2, '0');
            el.textContent = `${pad(hours)}:${pad(mins)}:${pad(secs)}`;
        };

        render();
        window.setInterval(render, 1000);
    });
}

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initMotion();
    initToasts();
    initQtySteppers();
    initAjaxAddToCart();
    initCartAutoUpdate();
    initCheckoutZoneCalculator();
    initAntiDoubleSubmit();
    initCopyButtons();
    initPaymentProofPreview();
    initPaymentCountdowns();
});
