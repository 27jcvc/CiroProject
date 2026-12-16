import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

/**
 * Simula el envío con los dos scripts reales sin enviar credenciales a la red.
 * @param {string} entry Archivo de inicio del formulario.
 * @param {string} password Valor de prueba del campo requerido.
 * @returns {boolean} Indica si el formulario bloqueó el envío.
 * @throws {Error} Si falla la carga o ejecución del script.
 */
function blocked(entry, password) {
    const input = {
        name: 'password', value: password, id: 'password',
        classList: { add() {}, remove() {} },
        hasAttribute: () => true, setAttribute() {}, removeAttribute() {}, addEventListener() {}
    };
    const message = { dataset: {}, setAttribute() {} };
    let submit;
    const form = {
        querySelectorAll: () => [input],
        querySelector: () => null,
        addEventListener(event, handler) { if (event === 'submit') submit = handler; }
    };
    const context = {
        window: {},
        document: {
            addEventListener(event, handler) { if (event === 'DOMContentLoaded') handler(); },
            querySelector: selector => selector.startsWith('form') ? form : selector === '.form-message' ? message : null,
            getElementById: () => null
        }
    };
    for (const script of ['auth-form.js', entry]) {
        const path = new URL('../public/js/' + script, import.meta.url);
        // El contexto aislado permite ejecutar el script con un documento simulado sin alterar los objetos
        // globales de Node.
        runInNewContext(readFileSync(path, 'utf8'), context, { filename: script });
    }
    let prevented = false;
    submit({ preventDefault() { prevented = true; } });
    if (prevented) assert.equal(message.textContent, entry === 'forms.js' ? 'Hi ha errors al formulari. Revisa els camps.' : 'Revisa els camps assenyalats.');
    return prevented;
}

assert.equal(blocked('login-form.js', 'abc'), false);
assert.equal(blocked('login-form.js', ''), true);
assert.equal(blocked('forms.js', 'abc'), true);
assert.equal(blocked('forms.js', 'Abcdefg1'), false);
console.log('4 casos de acceso y registro verificados');

