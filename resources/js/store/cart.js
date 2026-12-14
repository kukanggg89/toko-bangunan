import { formatRupiah } from '../lib/format';
import { postFormAsJson } from '../lib/http';
import { showToast } from '../ui/toast';

function updateCartBadges(count) {
    document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
        badge.textContent = String(count);
        badge.classList.toggle('hidden', count <= 0);
        badge.classList.toggle('inline-flex', count > 0);
    });
    document.querySelectorAll('[data-cart-badge-text]').forEach((badgeText) => {
        badgeText.textContent = String(count);
    });
}

export function initAjaxAddToCart() {
    document.querySelectorAll('form[data-ajax-cart-add]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            if (event.submitter?.hasAttribute('formaction')) return;
            event.preventDefault();
            const submitButton = event.submitter || form.querySelector('button[type="submit"]');
            if (submitButton) submitButton.disabled = true;

            try {
                const { response, payload } = await postFormAsJson(form.action, new FormData(form));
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
                showToast(payload.message || 'Masuk ke keranjang.', 'success', {
                    label: 'Lihat keranjang',
                    href: document.querySelector('[data-cart-link]')?.href ?? '/keranjang',
                });
            } catch {
                form.submit();
            } finally {
                if (submitButton) submitButton.disabled = false;
            }
        });
    });
}

export function initCartAutoUpdate() {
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
                try {
                    const formData = new FormData(form);
                    formData.set('quantity', String(parseInt(input.value || '1', 10)));
                    const { response, payload } = await postFormAsJson(form.action, formData);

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
                        document.querySelectorAll('[data-cart-subtotal]').forEach((subtotal) => {
                            subtotal.textContent = formatRupiah(payload.subtotal);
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
