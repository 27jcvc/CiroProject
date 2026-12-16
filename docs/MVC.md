# Guía MVC de ProjectCiro

## Recorrido de una petición

1. [index.php](../index.php) inicia la sesión, carga las clases de `App`, comprueba el esquema y delega la restauración de identidad a `RememberMe`. Si una excepción interrumpe una vista descarta la salida parcial antes de responder.
2. [MainController](../app/Controllers/MainController.php) busca la acción en [routes.php](../config/routes.php). Una clave desconocida produce un 404. Los alias de idioma y los enlaces antiguos se resuelven antes de cargar el controlador.
3. El controlador interpreta la petición, comprueba los permisos y reúne los datos. Los servicios aplican reglas compartidas. Los modelos ejecutan consultas preparadas y devuelven datos.
4. [View](../app/Helpers/View.php) carga la plantilla en un ámbito propio. `render()` escribe HTML y `capture()` devuelve el fragmento para un layout. AJAX y REST generan JSON sin cargar plantillas.

### Ejemplo de tienda

Al abrir `index.php?action=shop`, [ShopController](../app/Controllers/Shop/ShopController.php) selecciona el orden y la cantidad por página. La cantidad explícita de la URL tiene prioridad sobre la cuenta, la cookie y el valor inicial de seis. [Catalog::page](../app/Services/Catalog.php) pide el recuento y la página a [CatalogModel](../model/CatalogModel.php). La tienda y `ajax_action=articles_filter` usan esa misma operación.

El resultado contiene `articles` y `pagination`. Esta última contiene `page`, `limit`, `total` y `pages`. Una búsqueda sin coincidencias tiene cero páginas de resultados. La numeración de la interfaz empieza en uno. Si se cambia la tarjeta hay que revisar tanto [ArticlesPage.php](../view/shop/ArticlesPage.php) como el renderizado dinámico de [shop.js](../public/js/shop.js).

### Ejemplo del panel de cliente

En `?action=client&client_page=settings&settings_action=password` el primer controlador verifica la sesión y el token CSRF de los formularios POST. El de ajustes valida la contraseña. [AccountModel](../model/AccountModel.php) guarda el hash e invalida recordatorios y enlaces dentro de la misma transacción. Tras el éxito, una redirección 303 evita que recargar repita el formulario.

Cada sección del panel devuelve un array de datos. [ClientController](../app/Controllers/Client/ClientController.php) lo pasa a la plantilla y después inserta el HTML resultante en `ClientLayout`. Los mensajes de sesión se consumen en el controlador. Las plantillas reciben `$viewer` con id, nombre, correo y rol, además de `$csrfToken` y `$basePath`. Los valores siguen necesitando escape al insertarse en HTML.

### Administración

[AdminController](../app/Controllers/Admin/AdminController.php) comprueba el rol y selecciona una clase mediante `admin_page`. Las clases administrativas conservan su método `index()`. En productos, `admin_action` distingue listar, crear, guardar, consultar, editar, actualizar y eliminar. La clase prepara los campos de la vista, el servicio de fotos valida los archivos y el modelo guarda los datos. La primera imagen se usa como portada.

### Dos interfaces JSON

| Interfaz | Consumidor | Entrada | Respuesta |
|---|---|---|---|
| AJAX | Tienda y paneles laterales | `index.php?action=ajax&ajax_action=…`, sesión PHP y formulario | `success`, `message`, `data` o `errors` |
| REST | Clientes de la API | Rutas `/api/`, método HTTP, cuerpo JSON y JWT cuando corresponde | Los formatos se definen en `ApiController.php` |

La API de artículos tiene su propia consulta de listado. El filtro público de tienda solo muestra joyas disponibles. El PUT de artículo conserva stock, publicación y galería. El carrito sigue ligado a la sesión. Los favoritos se consultan por cuenta en MariaDB.

## Añadir una sección sin duplicar la navegación

1. Registra la clave en el mapa de [ClientController](../app/Controllers/Client/ClientController.php). Para una página pública nueva usa [routes.php](../config/routes.php).
2. Crea el modelo en `model/` si necesitas consultar datos. Recibe el ID autenticado desde el controlador. Incluye el ámbito de la cuenta en las consultas de datos privados.
3. Crea `app/Controllers/Client/EjemploController.php`. Valida la entrada y devuelve, por ejemplo, `return compact('items');`. Si varios controladores repiten la misma regla, colócala en un servicio.
4. Crea `view/client/ClientEjemplo.php` y añade el enlace en `ClientLayout.php`. Escapa los textos de usuario con `htmlspecialchars`. No pases la petición completa como datos de plantilla.
5. Comprueba los estados vacío, con datos, sin sesión y de error. Añade una comprobación a [mvc.php](../tests/mvc.php) o [http.mjs](../tests/http.mjs).

## Límites actuales

La aplicación combina controladores procedimentales y clases. Las funciones de persistencia siguen organizadas en archivos de modelo. Algunas vistas administrativas aún componen su layout mediante un búfer local. Las pantallas antiguas del carrito siguen accesibles por compatibilidad. Las pruebas automáticas no comprueban el aspecto visual ni la entrega externa de correo.
