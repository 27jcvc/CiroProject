/**
 * pages.js - Comportaments compartits de les pàgines (admin i client)
 *
 * Actualitza l'etiqueta dels interruptors de visibilitat
 * (<input data-switch data-on="Disponible" data-off="No disponible">).
 */
(function () {
  'use strict';

  // Direcciones y tarjetas comparten la confirmación, también al enviar con el teclado.
  // Escuchar submit en el documento permite confirmar también los envíos con el teclado y los de
  // formularios añadidos después.
  document.addEventListener('submit', function (event) {
    const message = event.target.dataset.confirm;
    if (message && !window.confirm(message)) event.preventDefault();
  });

  /**
   * El texto junto al interruptor debe reflejar su estado incluso al recuperar el formulario.
   * @param {HTMLInputElement} input Casilla que controla la etiqueta.
   * @returns {void}
   */
  function syncSwitchLabel(input) {
    var label = input.closest('.jd-detail') || input.closest('label');
    var target = label ? label.querySelector('[data-switch-label]') : null;
    if (!target) {
      return;
    }
    target.textContent = input.checked
      ? (input.dataset.on || 'Disponible')
      : (input.dataset.off || 'No disponible');
  }

  /**
   * Conecta los interruptores del fragmento recibido.
   * @param {ParentNode} root Contenedor que se recorre.
   * @returns {void}
   */
  function initSwitches(root) {
    (root || document).querySelectorAll('[data-switch]').forEach(syncSwitchLabel);
  }

  document.addEventListener('change', function (event) {
    var input = event.target.closest('[data-switch]');
    if (input) {
      syncSwitchLabel(input);
      
      // Enviar AJAX si está en admin y tiene data-id y data-field
      if (input.dataset.id && input.dataset.field && new URLSearchParams(window.location.search).get('action') === 'admin') {
        var articleId = input.dataset.id;
        // Bloqueamos el interruptor mientras responde el servidor. Si falla, restauramos
        // tanto la casilla como su texto para que la pantalla refleje el estado anterior.
        input.disabled = true;
        var available = input.checked;
        
        fetch('index.php?action=ajax&ajax_action=product_toggle_available', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: new URLSearchParams({ csrf_token: document.querySelector('meta[name="csrf-token"]').content, article_id: articleId, available: available ? '1' : '0' })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
          if (!data.success) {
            // Revertir el switch si falla
            input.checked = !available;
            syncSwitchLabel(input);
            console.error('Error:', data.message);
          }
        })
        .catch(function(err) {
          input.checked = !available;
          syncSwitchLabel(input);
          console.error('Error:', err);
        }).finally(function() { input.disabled = false; });
      }
    }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      initSwitches(document);
    });
  } else {
    initSwitches(document);
  }
})();
