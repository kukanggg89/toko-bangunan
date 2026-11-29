const rupiahFormatter = new Intl.NumberFormat('id-ID');
const kilometerFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

export function formatRupiah(amount) {
    return `Rp ${rupiahFormatter.format(amount)}`;
}

export function formatKm(distance) {
    return kilometerFormatter.format(distance);
}
