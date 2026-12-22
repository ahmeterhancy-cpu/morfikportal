// Alpine, Livewire ile birlikte gelir (layout'larda @livewireScripts).
document.addEventListener('alpine:init', () => {
    window.Alpine.data('copy', (text) => ({
        done: false,
        async run() {
            try { await navigator.clipboard.writeText(text); this.done = true; setTimeout(() => (this.done = false), 1800); } catch (e) {}
        },
    }));

    /*
     * Ana sayfa portal girişi: slaytlar kapının içinde değişir, geçişte girdap hızlanır (warp),
     * fare/dokunma derinlik verir, "Kapıdan geç" bağlantısı yaklaşma animasyonuyla sayfaya götürür.
     * Hareketi azalt tercihinde otomatik geçiş, derinlik ve yaklaşma animasyonu yoktur.
     */
    window.Alpine.data('portalHero', (cfg) => ({
        i: 0,
        n: cfg.n || 1,
        warp: false,
        entering: false,
        paused: false,
        hover: false,
        timer: null,
        reduce: window.matchMedia('(prefers-reduced-motion: reduce)').matches,

        init() {
            if (this.n > 1 && !this.reduce) {
                this.timer = setInterval(() => { if (!this.hover && !this.paused) this.go(this.i + 1); }, 7500);
            }
            const io = new IntersectionObserver(([e]) => { this.paused = !e.isIntersecting; }, { threshold: 0.15 });
            io.observe(this.$el);
            document.addEventListener('visibilitychange', () => { this.paused = document.hidden || this.paused; });
            this.$watch('paused', (v) => this.$el.classList.toggle('is-paused', v));
        },

        go(k) {
            const next = ((k % this.n) + this.n) % this.n;
            if (next === this.i) return;
            if (this.reduce) { this.i = next; return; }
            this.warp = true;
            setTimeout(() => { this.i = next; }, 300);
            setTimeout(() => { this.warp = false; }, 1200);
        },

        tilt(e) {
            if (this.reduce) return;
            const r = this.$refs.stage.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width - 0.5;
            const y = (e.clientY - r.top) / r.height - 0.5;
            const s = this.$refs.stage.style;
            s.setProperty('--rx', (x * 16).toFixed(2));
            s.setProperty('--ry', (y * 12).toFixed(2));
            s.setProperty('--px', x.toFixed(3));
            s.setProperty('--py', y.toFixed(3));
        },

        rest() {
            const s = this.$refs.stage.style;
            ['--rx', '--ry', '--px', '--py'].forEach((p) => s.setProperty(p, '0'));
        },

        enter(event, url) {
            if (this.reduce || event.ctrlKey || event.metaKey || event.shiftKey || event.button) return; // normal bağlantı davranışı
            event.preventDefault();
            this.entering = true;
            setTimeout(() => { window.location.href = url; }, 950);
        },
    }));
});
