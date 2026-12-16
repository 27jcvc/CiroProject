/**
 * El acceso solo comprueba los datos necesarios para entrar. Aplicar las reglas de alta aquí bloquearía cuentas antiguas.
 * @param {boolean} registration Activa los requisitos adicionales de alta.
 * @returns {void}
 */
window.initAuthForm = function initAuthForm(registration) {
    'use strict';

    const SELECTORS = {
        form: 'form[id="formulari"]',

        password: '#password',
        confirmPassword: '#confirm_password',

        submitBtn: 'button[type="submit"]',



        messageEl: '.form-message'
    };

    const PATTERNS = {
        email: /^[^\s@]+@[^\s@]+\.[^\s@]+$/,
        // Mínim 8 chars, 1 majúscula, 1 minúscula, 1 número
        password: /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/
    };

    const MESSAGES = {
        email: {
            required: 'El correu electrònic és obligatori.',
            invalid: 'Format de correu electrònic no vàlid.'
        },
        password: {
            required: 'La contrasenya és obligatòria.',
            weak: 'Mínim 8 caràcters, una majúscula, una minúscula i un número.'
        },
        confirmPassword: {
            required: 'Confirma la contrasenya.',
            mismatch: 'Les contrasenyes no coincideixen.'
        },
        nom: {
            required: 'El nom és obligatori.',
            short: 'El nom ha de tenir almenys 2 caràcters.'
        },
        generic: {
            error: registration ? 'Hi ha errors al formulari. Revisa els camps.' : 'Revisa els camps assenyalats.',

        }
    };


    /**
     * Asocia el mensaje y el estado accesible al campo.
     * @param {HTMLElement} input Control inválido.
     * @param {string} message Motivo del error.
     * @returns {void}
     */
    function showFieldError(input, message) {
        const errorId = input.id + '-error';
        const errorEl = document.getElementById(errorId);
        if (errorEl) {
            errorEl.textContent = message;
            errorEl.hidden = false;
        }
        // Marcar el estado del campo en el DOM permite que las ayudas de accesibilidad detecten el error
        // además del aviso visual.
        input.setAttribute('aria-invalid', 'true');
        input.classList.add('border-red-500', 'focus:ring-red-500');
        input.classList.remove('border-colorBorderDark', 'focus:ring-colorBorder');
    }

    /**
     * Retira la advertencia y restaura el aspecto del control.
     * @param {HTMLElement} input Control corregido.
     * @returns {void}
     */
    function clearFieldError(input) {
        const errorId = input.id + '-error';
        const errorEl = document.getElementById(errorId);
        if (errorEl) {
            errorEl.textContent = '';
            errorEl.hidden = true;
        }
        input.removeAttribute('aria-invalid');
        input.classList.remove('border-red-500', 'focus:ring-red-500');
        input.classList.add('border-colorBorderDark', 'focus:ring-colorBorder');
    }

    /**
     * Presenta un mensaje accesible para todo el formulario.
     * @param {string} message Aviso visible.
     * @param {string} [state] Tipo de aviso.
     * @returns {void}
     */
    function showFormMessage(message, state = 'error') {
        const msgEl = document.querySelector(SELECTORS.messageEl);
        if (msgEl) {
            msgEl.textContent = message;
            msgEl.dataset.state = state;
            msgEl.hidden = false;
            // Per a lectors de pantalla
            msgEl.setAttribute('role', 'alert');
            msgEl.setAttribute('aria-live', 'polite');
        }
    }

    /**
     * Limpia el aviso del intento anterior.
     * @returns {void}
     */
    function hideFormMessage() {
        const msgEl = document.querySelector(SELECTORS.messageEl);
        if (msgEl) {
            msgEl.hidden = true;
            msgEl.textContent = '';
        }
    }

    /**
     * Valida un campo según el formulario activo.
     * @param {HTMLInputElement} input Control que se comprueba.
     * @returns {boolean} Indica si el campo es válido.
     */
    function validateField(input) {
        const name = input.name;
        const value = input.value.trim();

        // Requerit
        if (input.hasAttribute('required') && !value) {
            showFieldError(input, MESSAGES[name]?.required || 'Aquest camp és obligatori.');
            return false;
        }

        // Validacions específiques
        switch (name) {
            case 'email':
                if (value && !PATTERNS.email.test(value)) {
                    showFieldError(input, MESSAGES.email.invalid);
                    return false;
                }
                break;

            case 'password':
                if (!registration) break;
                if (value && !PATTERNS.password.test(value)) {
                    showFieldError(input, MESSAGES.password.weak);
                    return false;
                }
                break;

            case 'confirm_password':
                if (!registration) break;
                const password = document.querySelector(SELECTORS.password)?.value;
                if (value && password !== value) {
                    showFieldError(input, MESSAGES.confirmPassword.mismatch);
                    return false;
                }
                break;

            case 'nom':
                if (!registration) break;
                if (value && value.length < 2) {
                    showFieldError(input, MESSAGES.nom.short);
                    return false;
                }
                break;
        }

        clearFieldError(input);
        return true;
    }

    /**
     * Revisa todos los campos para mostrar los errores juntos.
     * @param {HTMLFormElement} form Formulario enviado.
     * @returns {boolean} Indica si se puede enviar.
     */
    function validateForm(form) {
        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;

        inputs.forEach(input => {
            if (!validateField(input)) {
                isValid = false;
            }
        });

        // Validació addicional: confirm_password
        const password = form.querySelector(SELECTORS.password);
        const confirmPassword = form.querySelector(SELECTORS.confirmPassword);
        if (registration && password && confirmPassword && password.value !== confirmPassword.value) {
            showFieldError(confirmPassword, MESSAGES.confirmPassword.mismatch);
            isValid = false;
        }

        return isValid;
    }


    document.addEventListener('DOMContentLoaded', () => {
        const form = document.querySelector(SELECTORS.form);
        if (!form) return;

        // Validació en temps real (blur)
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            // Validar al sortir del camp
            input.addEventListener('blur', () => {
                if (input.hasAttribute('required') || input.value.trim()) {
                    validateField(input);
                }
            });

            // Netejar error en escriure
            input.addEventListener('input', () => {
                if (input.getAttribute('aria-invalid') === 'true') {
                    validateField(input);
                }
            });
        });

        // Submit normal del formulari: els controladors responen amb HTML o redirect,
        // no amb JSON. Fer-ho per fetch provocava "Error de connexió" en rebre HTML.
        form.addEventListener('submit', (e) => {
            if (registration) hideFormMessage();

            if (!validateForm(form)) {
                e.preventDefault();
                showFormMessage(MESSAGES.generic.error, 'error');
                // Focus al primer camp amb error
                const firstError = form.querySelector('[aria-invalid="true"]');
                if (firstError) {
                    firstError.focus();
                }
                return;
            }

            // Desactivar botó per evitar enviaments duplicats mentre el navegador navega
            const submitBtn = form.querySelector(SELECTORS.submitBtn);
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = registration ? 'Enviant...' : 'Entrant...';
                submitBtn.classList.add('opacity-75', 'cursor-wait');
            }
        });
    });

};
