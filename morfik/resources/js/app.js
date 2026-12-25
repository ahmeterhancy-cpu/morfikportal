// Alpine, Livewire ile birlikte gelir (layout'larda @livewireScripts).
// Küçük yardımcılar burada.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('copy', (text) => ({
        done: false,
        async run() {
            try { await navigator.clipboard.writeText(text); this.done = true; setTimeout(() => (this.done = false), 1800); } catch (e) {}
        },
    }));

    // Ay takvimi (x-ui.month-calendar): işaretli günler seçilebilir. Tarihler 'YYYY-AA-GG' metni; saat dilimi hesabı yok.
    // cfg: { marked: [...sıralı tarihler], selected, today, months: [12 ay adı], view: 'calendar'|'list' }
    window.Alpine.data('monthCalendar', (cfg = {}) => {
        const marked = cfg.marked || [];
        const start = cfg.selected || marked[0] || cfg.today || new Date().toISOString().slice(0, 10);
        const pad = (n) => String(n).padStart(2, '0');
        return {
            marked,
            selected: cfg.selected || marked[0] || null,
            month: start.slice(0, 7),
            today: cfg.today || null,
            view: cfg.view || 'calendar',
            labels: cfg.labels || {},
            time: '',
            shift(delta) {
                let [y, m] = this.month.split('-').map(Number);
                m += delta;
                while (m < 1) { m += 12; y--; }
                while (m > 12) { m -= 12; y++; }
                this.month = y + '-' + pad(m);
            },
            canShift(delta) {
                if (!marked.length) return false;
                const first = marked[0].slice(0, 7);
                const last = marked[marked.length - 1].slice(0, 7);
                const lo = this.today && this.today.slice(0, 7) < first ? this.today.slice(0, 7) : first;
                return delta < 0 ? this.month > lo : this.month < last;
            },
            title() {
                const [y, m] = this.month.split('-').map(Number);
                return (cfg.months ? cfg.months[m - 1] : pad(m)) + ' ' + y;
            },
            cells() {
                const [y, m] = this.month.split('-').map(Number);
                const lead = (new Date(Date.UTC(y, m - 1, 1)).getUTCDay() + 6) % 7; // Pazartesi ilk gün
                const count = new Date(Date.UTC(y, m, 0)).getUTCDate();
                const out = [];
                for (let i = 0; i < lead; i++) out.push({ key: this.month + '-b' + i, day: null });
                for (let d = 1; d <= count; d++) {
                    const key = this.month + '-' + pad(d);
                    out.push({ key, day: d, marked: marked.includes(key), today: key === this.today });
                }
                return out;
            },
            pick(key) {
                if (marked.includes(key)) { this.selected = key; this.time = ''; }
            },
        };
    });
});
