// Posiciona el menú de la cuenta. El botón sirve de referencia para colocar las opciones al abrirlo.
(() => {
    const panel = document.getElementById('account-panel');
    const trigger = document.querySelector('[popovertarget="account-panel"]');
    if (!panel || !trigger) return;

    // El navegador abre y cierra el desplegable. Aquí solo ajustamos su posición al botón y al espacio visible.
    /**
     * El menú se abre junto al botón de cuenta. Si no cabe, se ajusta al espacio libre de la ventana.
     * @returns {void}
     */
    function positionPanel() {
        if (!panel.matches(':popover-open')) return;
        // Las coordenadas se miden respecto a la ventana para poder limitar la posición del menú al
        // espacio visible.
        const rect = trigger.getBoundingClientRect();
        const margin = 12;
        const maxLeft = document.documentElement.clientWidth - panel.offsetWidth - margin;
        const left = Math.max(margin, Math.min(rect.right - panel.offsetWidth, maxLeft));
        const headerBottom = trigger.closest('header').getBoundingClientRect().bottom;
        const top = Math.max(margin, Math.min(headerBottom + 11, innerHeight - panel.offsetHeight - margin));
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
    }

    panel.addEventListener('beforetoggle', event => {
        if (event.newState === 'open') requestAnimationFrame(positionPanel);
    });
    window.addEventListener('resize', positionPanel);
    window.addEventListener('scroll', () => {
        if (panel.matches(':popover-open')) panel.hidePopover();
    }, { passive: true });
    document.addEventListener('focusin', event => {
        if (panel.matches(':popover-open') && event.target !== trigger && !panel.contains(event.target)) {
            panel.hidePopover();
        }
    });
})();
