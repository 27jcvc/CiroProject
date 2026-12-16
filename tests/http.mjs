// Comprueba las respuestas del servidor local. Requiere que la aplicación esté funcionando en XAMPP.
// Ejecutar con Apache y MariaDB en marcha. Usa una sesión de carrito nueva y no crea cuentas.
import assert from 'node:assert/strict';

const base = new URL(process.argv[2] || 'http://localhost/ProjectCiro/');
let checks = 0;
/**
 * Comprueba el estado HTTP sin seguir redirecciones.
 * @param {string} path Ruta de prueba.
 * @param {number} [status=200] Código esperado.
 * @param {Object} [options] Opciones de fetch.
 * @returns {Promise<Response>} Respuesta comprobada.
 * @throws {Error} Si la red falla o el código recibido difiere del esperado.
 */
async function request(path, status = 200, options = {}) {
    // El modo manual permite comprobar el estado de la primera respuesta antes de que el navegador
    // siga una redirección.
    const response = await fetch(new URL(path, base), { redirect: 'manual', ...options });
    assert.equal(response.status, status, path);
    checks++;
    return response;
}
/**
 * Construye la ruta pública de prueba.
 * @param {string} action Acción del controlador.
 * @returns {string} Ruta relativa.
 */
const page = action => 'index.php?action=' + action;
for (const action of ['home','inicio','inici','home_publicacions','contacte','contact','contacto',
    'shop','home_productes','tienda_favoritos_login','login','register','forgot-password']) {
    const html = await (await request(page(action))).text();
    assert.match(html, /<\/html>/i);
    assert.doesNotMatch(html, /Warning:|Fatal error:|Parse error:/i);
}
for (const name of ['client','admin']) await request(page(name), 302);
await request(page('missing'), 404);
await request(page('shop&id=0'), 404);
await request(page('forgot-password'), 403, { method: 'POST' });
await request('api/health');
await request('api/articles');
await request('api/auth/me', 401);
await request('api/unknown', 404);
for (const asset of ['css/shop.css','css/auth.css','js/shop.js','js/contact.js']) {
    await request('public/' + asset);
}

/**
 * Construye la ruta de prueba de AJAX.
 * @param {string} name Acción AJAX.
 * @returns {string} Ruta relativa.
 */
const ajax = name => page('ajax&ajax_action=' + name);
await request(ajax('wishlist_get'), 401);
const result = await (await request(ajax('articles_filter&limit=6&sort=preu&order=ASC'))).json();
assert.equal(result.success, true);
const { articles, pagination } = result.data;
assert.equal(pagination.limit, 6);
assert.ok(articles.length <= 6);
assert.ok(articles.every((a,i) => !i || Number(articles[i-1].preu) <= Number(a.preu)));

const article = articles.find(a => Number(a.stock) > 0);
if (article) {
    await request(page('shop&id=' + article.id));
    const post = { method: 'POST', body: new URLSearchParams({ article_id: article.id, quantity: 1 }) };
    const response = await request(ajax('cart_add'), 200, post);
    // La primera visita puede regenerar el ID. El navegador conserva la última cookie.
    const cookie = response.headers.getSetCookie().filter(line => line.startsWith('PHPSESSID=')).at(-1).split(';')[0];
    const headers = { cookie };
    assert.equal((await response.json()).data.cart_count, 1);
    const cart = await (await request(ajax('cart_get'), 200, { headers })).json();
    assert.equal(cart.data.count, 1);
    await request(ajax('cart_update'), 409, { ...post, headers,
        body: new URLSearchParams({ article_id: article.id, quantity: Number(article.stock) + 1 }) });
    const removed = await request(ajax('cart_remove'), 200, { ...post, headers });
    assert.equal((await removed.json()).data.cart_count, 0);
} else {
    console.log('Carrito omitido porque la primera página no tiene existencias.');
}
console.log(checks + ' respuestas HTTP verificadas');
