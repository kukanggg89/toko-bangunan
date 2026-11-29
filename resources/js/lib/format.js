const rupiahFormatter = new Intl.NumberFormat('id-ID');
const decimalFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
const kilometerFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

export function formatRupiah(amount) {
    return `Rp ${rupiahFormatter.format(amount)}`;
}

export function formatDecimal(value) {
    return decimalFormatter.format(value);
}

export function formatKm(distance) {
    return kilometerFormatter.format(distance);
}
