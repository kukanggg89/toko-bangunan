import { toDateKey, todayKey } from './shared';

const PRESETS = [
    { key: 'today', label: 'Hari ini' },
    { key: '7d', label: '7 hari terakhir' },
    { key: '30d', label: '30 hari terakhir' },
    { key: 'month', label: 'Bulan ini' },
    { key: 'all', label: 'Semua waktu' },
];

const ALL_LABEL = 'Semua';

const monthFormat = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric' });
const shortFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' });

const daysAgo = (days) => {
    const date = new Date();
    date.setDate(date.getDate() - days);
    return toDateKey(date);
};

const parseKey = (key) => {
    const [year, month, day] = key.split('-').map(Number);
    return new Date(year, month - 1, day);
};

function presetRange(key) {
    const today = todayKey();
    const ranges = {
        today: [today, today],
        '7d': [daysAgo(6), today],
        '30d': [daysAgo(29), today],
        month: [`${today.slice(0, 8)}01`, today],
        all: [null, null],
    };
    return ranges[key];
}

export default (initialPreset = 'all', initialFrom = null, initialTo = null) => ({
    open: false,
    presets: PRESETS,
    preset: initialPreset,
    from: initialFrom,
    to: initialTo,
    anchor: null,
    hovered: null,
    cursor: new Date(new Date().getFullYear(), new Date().getMonth(), 1),
    weekdays: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],

    init() {
        if (this.from === null && this.to === null) {
            [this.from, this.to] = presetRange(initialPreset);
            return;
        }
        const match = PRESETS.find((preset) => {
            const [from, to] = presetRange(preset.key);
            return from === this.from && to === this.to;
        });
        this.preset = match ? match.key : 'custom';
    },

    get label() {
        if (this.preset !== 'custom') return PRESETS.find((preset) => preset.key === this.preset).label;
        if (this.from === this.to) return shortFormat.format(parseKey(this.from));
        return `${shortFormat.format(parseKey(this.from))} - ${shortFormat.format(parseKey(this.to))}`;
    },

    get triggerLabel() {
        return this.preset === 'all' ? ALL_LABEL : this.label;
    },

    get monthLabel() {
        return monthFormat.format(this.cursor);
    },

    get canGoNext() {
        const now = new Date();
        return this.cursor < new Date(now.getFullYear(), now.getMonth(), 1);
    },

    get days() {
        const year = this.cursor.getFullYear();
        const month = this.cursor.getMonth();
        const leading = (new Date(year, month, 1).getDay() + 6) % 7;
        const total = new Date(year, month + 1, 0).getDate();
        const today = todayKey();
        const cells = Array.from({ length: leading }, (_, index) => ({ key: `blank-${index}`, blank: true }));

        for (let day = 1; day <= total; day++) {
            const key = toDateKey(new Date(year, month, day));
            cells.push({ key, day, blank: false, isToday: key === today, disabled: key > today });
        }

        return cells;
    },

    toggle() {
        this.open = !this.open;
        if (this.open && this.to) this.cursor = new Date(parseKey(this.to).getFullYear(), parseKey(this.to).getMonth(), 1);
    },

    choosePreset(key, event) {
        this.preset = key;
        [this.from, this.to] = presetRange(key);
        this.anchor = null;
        this.finish(event);
    },

    pick(key, event) {
        if (this.anchor === null) {
            this.anchor = key;
            return;
        }

        [this.from, this.to] = [this.anchor, key].sort();
        this.anchor = null;
        this.preset = 'custom';
        this.finish(event);
    },

    reset() {
        this.preset = 'all';
        [this.from, this.to] = presetRange('all');
        this.anchor = null;
        this.open = false;
        this.$dispatch('date-range', { from: null, to: null });
    },

    finish(event) {
        this.open = false;
        this.$dispatch('date-range', { from: this.from, to: this.to });
        this.$refs.trigger.focus({ focusVisible: event?.detail === 0 });
    },

    shiftMonth(delta) {
        this.cursor = new Date(this.cursor.getFullYear(), this.cursor.getMonth() + delta, 1);
    },

    rangeEdges() {
        if (this.anchor !== null) return [this.anchor, this.hovered ?? this.anchor].sort();
        return [this.from, this.to];
    },

    isInRange(key) {
        const [start, end] = this.rangeEdges();
        return start !== null && end !== null && key > start && key < end;
    },

    isEdge(key) {
        const [start, end] = this.rangeEdges();
        return key === start || key === end;
    },
});
