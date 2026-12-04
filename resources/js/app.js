// WafGuard UI helpers (Alpine + theme persistence)
window.wafguardTheme = {
    get() {
        return localStorage.getItem('wafguard_theme') || 'daylight';
    },
    set(mode) {
        const next = mode === 'night' ? 'night' : 'daylight';
        localStorage.setItem('wafguard_theme', next);
        document.documentElement.classList.toggle('dark', next === 'night');
        window.dispatchEvent(new CustomEvent('wafguard-theme-changed', { detail: next }));
        return next;
    },
};

document.addEventListener('livewire:navigated', () => {
    const mode = window.wafguardTheme.get();
    document.documentElement.classList.toggle('dark', mode === 'night');
});
