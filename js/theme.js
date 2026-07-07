(() => {
    'use strict';

    const STORAGE_KEY = 'sad_theme';

    /**
     * Aplica el tema Bootstrap 5 (light/dark) y sincroniza el switch del sidebar.
     * @param {'light'|'dark'} theme
     */
    function aplicarTema(theme) {
        const temaValido = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-bs-theme', temaValido);

        const switchEl = document.getElementById('switch-modo-oscuro');
        if (switchEl) {
            switchEl.checked = temaValido === 'dark';
        }
    }

    function initModoOscuro() {
        const guardado = localStorage.getItem(STORAGE_KEY);
        aplicarTema(guardado === 'dark' ? 'dark' : 'light');

        const switchEl = document.getElementById('switch-modo-oscuro');
        if (!switchEl) {
            return;
        }

        switchEl.addEventListener('change', () => {
            const theme = switchEl.checked ? 'dark' : 'light';
            localStorage.setItem(STORAGE_KEY, theme);
            aplicarTema(theme);
        });
    }

    window.SAD_aplicarTema = aplicarTema;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initModoOscuro);
    } else {
        initModoOscuro();
    }
})();
