// setMode cambia la opción activa del formulario y selectFromLink la selecciona desde un enlace de contacto.
// Alterna entre una consulta general y una joya personalizada. El envío pertenece al controlador público.
(function () {
    var tabs = { dubte: document.getElementById('tab-dubte'), custom: document.getElementById('tab-custom') };
    var customFields = document.querySelectorAll('[data-custom]');
    var label = document.getElementById('missatge-label');
    var on = ['bg-colorPrimary', 'text-colorBtnText', 'border-colorPrimary'];
    var off = ['bg-white', 'text-colorTitol', 'border-colorBorderDark'];
    /**
     * Los campos de encargos se desactivan al pasar a consultas para que el navegador no envíe sus valores.
     * @param {string} mode dubte para consultas o custom para encargos.
     * @returns {void}
     */
    function setMode(mode) {
        var custom = mode === 'custom';
        Object.keys(tabs).forEach(function (k) {
            var active = k === mode;
            tabs[k].setAttribute('aria-pressed', String(active));
            on.forEach(function (c) { tabs[k].classList.toggle(c, active); });
            off.forEach(function (c) { tabs[k].classList.toggle(c, !active); });
        });
        customFields.forEach(function (el) { el.hidden = !custom; el.querySelector('input,select').disabled = !custom; });
        label.textContent = custom ? "Explica'ns la teva idea" : "Explica'ns el teu dubte";
    }
    const file = document.getElementById('referencia');
    file.addEventListener('change', () => {
        document.getElementById('file-name').textContent = file.files[0]?.name || '';
    });
    /**
     * Elige el modo de contacto a partir del fragmento de la URL.
     * @returns {void}
     */
    function selectFromLink() {
        setMode(location.hash === '#dubte' || location.hash === '#contact-form' ? 'dubte' : 'custom');
    }
    selectFromLink();
    // El navegador puede cambiar el fragmento al volver atrás sin recargar la página. Este evento
    // sincroniza la pestaña con la URL.
    window.addEventListener('hashchange', selectFromLink);
    tabs.dubte.addEventListener('click', function () { setMode('dubte'); });
    tabs.custom.addEventListener('click', function () { setMode('custom'); });
})();
