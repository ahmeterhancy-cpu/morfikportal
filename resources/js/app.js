// Alpine, Livewire ile birlikte gelir (layout'larda @livewireScripts).
// Küçük yardımcılar burada.
document.addEventListener('alpine:init', () => {
    window.Alpine.data('copy', (text) => ({
        done: false,
        async run() {
            try { await navigator.clipboard.writeText(text); this.done = true; setTimeout(() => (this.done = false), 1800); } catch (e) {}
        },
    }));
});
