
«Ciro es una tienda de joyas hecha con PHP y MySQL. Uso MVC para separar el acceso a datos, las decisiones de cada petición y la presentación. PHP genera la página inicial y JavaScript actualiza algunas partes, como los favoritos, sin recargar toda la web».

## 1. Sigue una petición desde el navegador

Abre el catálogo y pulsa sobre una joya. En la dirección verás algo parecido a `index.php?action=shop&id=22`. El número depende de la joya elegida.

| Archivo | Qué conviene señalar |
|---|---|
| [index.php](../index.php) | Prepara la aplicación y las funciones compartidas. |
| [routes.php](../config/routes.php) | Relaciona la acción shop con el controlador de tienda. |
| [MainController.php](../app/Controllers/MainController.php) | Resuelve qué controlador debe atender la petición. |
| [ShopController.php](../app/Controllers/Shop/ShopController.php) | Distingue el listado de la consulta de una joya por ID. |
| [ProductController.php](../app/Controllers/Shop/ProductController.php) | Prepara los datos de la ficha. |
| [CatalogModel.php](../model/CatalogModel.php) | Consulta las joyas visibles en la tienda. |
| [View.php](../app/Helpers/View.php) | Pone los datos preparados por el controlador a disposición de la plantilla. |
| [ProductView.php](../view/shop/ProductView.php) | Compone el HTML de la ficha con esos datos. |

Para explicar MVC, señala una consulta en el modelo, una decisión en el controlador y el nombre de la joya en la vista. El mismo artículo puede tener distinta presentación en la tienda y en administración.

## 2. Muestra qué ocurre al pulsar el corazón

1. Sin sesión, la ficha marca el botón con el atributo `data-product-login`.
2. [product.js](../public/js/product.js) detecta esa marca y pide a `openAuthModal` que abra el aviso de [Drawers.php](../view/shared/Drawers.php).
3. Con sesión, `toggleWishlist` en [shop.js](../public/js/shop.js) solicita el cambio de favorito. Mientras espera, guarda el ID en `pendingFavorites` para evitar cambios duplicados.
4. [AjaxController.php](../app/Controllers/Api/AjaxController.php) recibe la operación. El navegador obtiene una respuesta JSON y puede actualizar los corazones y el contador.

**Demostración.** En las herramientas del navegador abre Red, filtra por Fetch/XHR y pulsa el corazón con sesión iniciada. Enseña la operación y la respuesta. Evita proyectar cookies o tokens de sesión.

## 3. Explica la administración de joyas

En [ProductsController.php](../app/Controllers/Admin/ProductsController.php) busca `$action`. La acción permite que un mismo controlador atienda varias pantallas.

- **Listado.** [AdminProductsModel.php](../model/AdminProductsModel.php) devuelve las filas y el total de coincidencias. Si hay 42 resultados y caben 20 en cada página, se necesitan tres páginas.
- **Edición.** El controlador valida los campos y [JewelPhotos.php](../app/Services/JewelPhotos.php) prepara las fotos. La primera se guarda como portada y el resto como galería. El modelo usa parámetros para enviar los valores a la consulta SQL.
- **Visibilidad.** En [pages.js](../public/js/pages.js) busca `product_toggle_available`. Al cambiar el interruptor, se envían el ID, la disponibilidad y el token CSRF. El servidor comprueba los permisos. Si la petición falla, la interfaz restaura el valor previo.
- **Borrado.** GET abre la confirmación. Solo al confirmar mediante POST se solicita el borrado. Tras procesarlo, una redirección lleva al listado y el aviso de sesión se muestra una vez. Puedes demostrar el diálogo pulsando Cancelar.

**Pregunta habitual.** ¿Qué diferencia hay entre stock y visibilidad? El stock cuenta unidades. La visibilidad decide si la joya aparece en el catálogo, incluso cuando aún quedan unidades.

## 4. Localiza cada cambio visual

| Si quieres cambiar… | Busca en… |
|---|---|
| El HTML de las tarjetas iniciales | [ArticlesPage.php](../view/shop/ArticlesPage.php) |
| Las tarjetas que aparecen al paginar | [shop-catalog.js](../public/js/shop-catalog.js) |
| La cesta y los favoritos laterales | [shop-drawers.js](../public/js/shop-drawers.js) |
| El tema y las rutas que analiza Tailwind | [styles.css](../public/src/styles.css) |
| La compilación y los avisos de Firefox | [FRONTEND.md](../public/FRONTEND.md) |

Las tarjetas creadas por PHP y las que añade JavaScript comparten atributos de datos. El evento de clic llega a un controlador común en el documento. Esta técnica se llama delegación de eventos y evita registrar de nuevo los botones al cambiar de página.

## 5. Cómo leer las expresiones de PHP

| Expresión del proyecto | Cómo leerla en voz alta |
|---|---|
| `$_SESSION['user_rol'] ?? ''` | Usa el rol de la sesión. Si falta o vale null, usa una cadena vacía. |
| `$stock === false` | La validación ha fallado. El entero cero significa que el artículo está agotado y se acepta. |
| `[$products, $total] = listAdminProducts(...)` | Una llamada devuelve dos resultados. El primero contiene las joyas de la página y el segundo el total de coincidencias. |
| `compact('page', 'view', 'search')` | Crea un array con esas tres claves y los valores de las variables del mismo nombre. |
| `array_intersect($sizes, $seleccion)` | Conserva las medidas permitidas que también aparecen en la selección. Aquí $seleccion representa las medidas recibidas. |
| `array &$created` | El servicio puede añadir rutas a la misma lista que consulta el controlador. |
| `string\|false` | La función puede devolver texto o el valor booleano false. Consulta la función para saber qué significa cada caso. |
| `never` | La función termina la ejecución o lanza una excepción. El código que la llamó no se reanuda. |

### Ejemplo para explicar una edición fallida

Imagina que una joya tiene dos fotos y quieres conservar la primera y subir otra.

1. El formulario envía el índice de la foto que conservas. [JewelPhotos.php](../app/Services/JewelPhotos.php) busca ese índice en la galería guardada.
2. El servicio calcula una huella del archivo nuevo. Si crea un archivo, registra su ruta en la lista compartida con el controlador.
3. Si la base de datos rechaza la edición por un nombre duplicado, el controlador usa esa lista para limpiar los archivos recién creados.
4. La foto que ya existía queda fuera de esa limpieza. Este ejemplo explica por qué el controlador necesita conocer las rutas nuevas incluso cuando ocurre un error.

### Tres preguntas distintas al guardar como administrador

- **¿Quién hace la petición?** El identificador de la sesión señala la cuenta activa.
- **¿Puede administrar joyas?** [AdminController.php](../app/Controllers/Admin/AdminController.php) comprueba el rol antes de cargar el módulo.
- **¿El formulario lleva el token esperado?** [ProductsController.php](../app/Controllers/Admin/ProductsController.php) compara el token recibido con el de la sesión antes de procesar un POST. Después valida los datos, como el precio y el stock.

## 6. Cómo orientarte entre archivos de nombre parecido

### Direcciones del cliente

Empieza por [AddressesController.php](../app/Controllers/Client/AddressesController.php). Identifica de dónde salen la cuenta activa y la dirección concreta. Un cliente puede tener varias direcciones, por lo que ambos identificadores cumplen funciones distintas.

| Archivo | Pregunta que responde |
|---|---|
| [AddressesModel.php](../model/AddressesModel.php) | ¿Qué consultas leen, guardan o eliminan direcciones? |
| [ClientController.php](../app/Controllers/Client/ClientController.php) | ¿Cómo se monta esta sección dentro del panel? |
| [ClientLayout.php](../view/client/ClientLayout.php) | ¿Qué navegación comparten los apartados de cliente? |
| [ClientAddresses.php](../view/client/ClientAddresses.php) | ¿Dónde están el listado y los formularios? |
| [pages.js](../public/js/pages.js) | ¿Qué pide confirmación antes de enviar el formulario de borrado? |

### Sesión y acceso persistente

Si te preguntan por qué hay varios servicios para entrar en la tienda, sigue una visita en orden.

1. [LoginAttempts.php](../app/Services/LoginAttempts.php) decide si se requiere una prueba adicional y procesa el intento de acceso.
2. Cuando corresponde, [Recaptcha.php](../app/Services/Recaptcha.php) verifica la respuesta del formulario. La clave pública identifica el formulario y la comprobación se realiza en el servidor.
3. [UserSession.php](../app/Services/UserSession.php) prepara la identidad de la cuenta para las peticiones siguientes.
4. Si el usuario elige recordar el dispositivo, [RememberMe.php](../app/Services/RememberMe.php) gestiona el acceso persistente. Compara los métodos issue y restore para distinguir la emisión de la credencial y su uso posterior.

### Ejercicio de lectura de la cesta

Abre [Cart.php](../app/Services/Cart.php) y compara add con setQuantity. Si tienes dos unidades y quieres terminar con cinco, puedes añadir tres o fijar la cantidad en cinco. Al explicar el código, señala cuál de las dos operaciones recibe una diferencia y cuál recibe el valor final.

## 7. Cómo seguir una llamada a otro archivo

En [ShopView.php](../view/shop/ShopView.php) encontrarás esta línea al final de la página.

```php
<?php require __DIR__ . '/../shared/Drawers.php'; ?>
```

Lee la expresión de izquierda a derecha. PHP parte de la carpeta de la plantilla
(`view/shop`), une con el punto la segunda parte de la ruta, sube un nivel
con `../` y entra en `shared`. Ejecuta [Drawers.php](../view/shared/Drawers.php)
en ese punto y después continúa con el cierre de la página. El navegador recibe
el HTML resultante en una sola respuesta.

En [End.php](../view/shared/End.php) verás `__DIR__ . '/Drawers.php'`.
Los dos archivos ya están en la misma carpeta. Por eso aquí no hace falta subir un nivel.

| Código | Qué buscar en el archivo de destino |
|---|---|
| `require` de una vista | El HTML que se inserta en ese punto y las variables que utiliza. |
| `require_once` de un modelo | Las funciones o clases disponibles a partir de ahí. PHP evita volver a cargar el archivo en la misma petición. |
| `$routes = require ...` | El array que devuelve config/routes.php con return. |
| `require __DIR__ . '/' . $controller . '.php'` | El nombre seleccionado en el mapa de acciones de MainController.php. |

Si falta un archivo obligatorio, `require` produce un error que interrumpe la ejecución si no se captura. Con `include`, PHP emite un aviso y normalmente continúa.

## 8. Cómo comprobar el proyecto

En XAMPP para Windows, si el terminal no reconoce `php`, usa `C:\xampp\php\php.exe` en su lugar.

Desde la raíz, con PHP y Node disponibles, ejecuta `php tests/mvc.php` para comprobar las reglas del proyecto y `php tests/assets.php` para buscar estilos y scripts incrustados. Con la web local activa, `node tests/http.mjs` comprueba respuestas HTTP. Complementa estas pruebas navegando como visitante, cliente y administrador, porque cada perfil tiene opciones distintas.
