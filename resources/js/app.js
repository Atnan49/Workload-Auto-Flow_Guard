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

function bootJevBuddy() {
    if (!document.querySelector('[data-jev-buddy-3d]')) {
        return;
    }
    import('./jev-buddy-3d').then(({ initJevBuddy3D }) => {
        initJevBuddy3D();
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootJevBuddy);
} else {
    bootJevBuddy();
}

document.addEventListener('livewire:navigated', () => {
    const mode = window.wafguardTheme.get();
    document.documentElement.classList.toggle('dark', mode === 'night');
    bootJevBuddy();
});
