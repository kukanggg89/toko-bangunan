import { formatRupiah } from '../lib/format';

export function initCheckoutTotals() {
    const zoneSelect = document.querySelector('[data-zone-select]');
    const subtotalEl = document.querySelector('[data-checkout-subtotal]');
    const shippingEl = document.querySelector('[data-checkout-shipping]');
    const totalEl = document.querySelector('[data-checkout-total]');
    if (!zoneSelect || !subtotalEl || !shippingEl || !totalEl) return;

    const subtotal = parseInt(subtotalEl.getAttribute('data-checkout-subtotal') || '0', 10);

    const updateTotals = () => {
        const option = zoneSelect.options[zoneSelect.selectedIndex];
        const fee = parseInt(option?.getAttribute('data-fee') || '0', 10);
        shippingEl.textContent = option && option.value ? formatRupiah(fee) : 'Pilih wilayah dulu';
        totalEl.textContent = formatRupiah(subtotal + (option && option.value ? fee : 0));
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

        const addressFields = document.querySelector('[data-new-address-fields]');
        const saveAddress = document.querySelector('input[name="save_address"]');

        savedRadios.forEach((radio) => {
            radio.addEventListener('change', () => {
                const isNew = radio.value === 'new';
                addressFields?.classList.toggle('hidden', !isNew);
                if (!isNew && saveAddress) saveAddress.checked = false;
                if (isNew) {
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
