# Recursos de ProjectCiro

Ejecuta estos comandos desde la raíz de ProjectCiro. Si faltan las dependencias, instálalas con `npm --prefix public ci`.

- `npm --prefix public run build:css` regenera el CSS minificado para publicar.
- `npm --prefix public run watch:css` recompila mientras editas.

Tailwind 4 toma el tema y las rutas de búsqueda de `public/src/styles.css`. El navegador carga `public/src/output.css`. No edites ese resultado a mano. Escribe las clases completas en las vistas o en los scripts para que el compilador las detecte. Los estilos específicos de cada página viven en `public/css`.

## Flujo de la tienda

Los controladores preparan datos y los modelos consultan la base de datos. Las vistas imprimen HTML y atributos de datos. Los eventos se registran en archivos JS externos.

Las dos entradas de la tienda, `view/shared/Start.php` y `view/shop/ShopView.php`, cargan los scripts con defer en este orden.

1. `shop-drawers.js` define los paneles de cesta y favoritos.
2. `shop-catalog.js` define filtros, resultados y paginación.
3. `shop.js` inicializa ambos con el mismo estado, cliente AJAX y funciones de formato. Gestiona las acciones de las tarjetas mediante delegación de eventos.

Al modificar una tarjeta, revisa el HTML inicial en `view/shop/ArticlesPage.php` y el que genera `shop-catalog.js` al cambiar de página. Ambos deben mantener los atributos data-card-cart y data-card-favorite.

## Comprobaciones

### Cómo explicar los mensajes de Firefox

El navegador lee el HTML que devuelve PHP. La etiqueta `link rel="icon"` de
`view/shared/Favicon.php` indica dónde está el logo de la pestaña. Sin esa
referencia, Firefox puede pedir `/favicon.ico` en la raíz de Apache, fuera de
ProjectCiro. Un 404 significa que el servidor no encontró el archivo solicitado.

Un aviso CSS afecta a una declaración concreta. El resto de la hoja sigue funcionando.
Tailwind incluye ajustes de tamaño de texto para WebKit y suavizado de fuentes
para Firefox en macOS. El comando de compilación pasa la salida a `build-css.cjs`,
que protege estos ajustes con `@supports`. El navegador aplica cada ajuste
si reconoce la combinación de propiedad y valor.

La hoja `css/icons.css` selecciona los dibujos por su código dentro de las fuentes
de Font Awesome. Las fuentes se descargan desde cdnjs. Si añades un icono,
comprueba que su clase tenga una regla en esa hoja y que use la familia correcta.

### Pruebas del proyecto

Con PHP en el PATH ejecuta `php tests/assets.php` para detectar recursos incrustados y `php tests/mvc.php` para comprobar la separación de capas. Con Apache y MySQL activos ejecuta `node tests/http.mjs`. En el navegador cambia de página, añade un producto, abre la cesta y retíralo. Comprueba también el aviso de favoritos como visitante.
