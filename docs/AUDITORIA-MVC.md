# Auditoría MVC de ProjectCiro

## Fase 1. Estado previo y prioridades

Base e116b56 de Backend. El árbol de Git estaba limpio. Pasaron tests/mvc.php, tests/assets.php y las 33 comprobaciones de tests/http.mjs. El [inventario](INVENTARIO-MVC.md) separa las dependencias de la aplicación. De los 746 archivos versionados, 114 eran PHP y 568 pertenecían a public/node_modules.

El proyecto combina controladores procedimentales y clases. El flujo normal es index.php, config/routes.php, controlador, servicio o modelo y vista o JSON. La inspección estática no encontró consultas PDO en las vistas. La principal desviación fue mezclar reglas con la preparación de respuestas. Las líneas siguientes son anteriores a la refactorización.

| Prioridad | Archivo y líneas | Hallazgo y plan |
| --- | --- | --- |
| 1 | app/Controllers/Shop/ProductController.php 17–32 | Clasifica joyas, recompone fotos y selecciona relacionadas. Pasar las reglas a Jewel. |
| 1 | app/Controllers/Admin/ProductsController.php 53–83 | Repite la galería y valida precio, categoría, medidas y existencias. Compartir la galería y separar la validación. |
| 1 | app/Controllers/Client/SettingsController.php 23–63 y app/Controllers/Auth/RegisterController.php 39–76 | Validación de perfil y contraseña en la petición. Mantener el orden de errores de cada flujo en AccountRules. |
| 1 | view/client/ClientOrderDetail.php 116 | Multiplicación de precio histórico y cantidad dentro del HTML. Calcular el importe al leer las líneas. |
| 2 | view/admin/AdminProductsGrid.php 29–44 y AdminProductsTable.php 57–72 | Preparación idéntica y etiquetas inferidas. Compartir un formato de fila sin mezclar etiquetas de administración con la tienda. |
| 2 | app/Controllers/Admin/ClientsController.php 28, OrdersController.php 26, ProductsController.php 153, app/Controllers/Client/OrdersController.php 20 y model/ClientOrdersModel.php 93 | Repetición del cálculo de páginas. Distinguir listados vacíos de la API. |
| 2 | model/ApiArticleModel.php 21–34 y 59–67, model/CatalogModel.php 110–113 | Ordenaciones repetidas y riesgo de divergencia entre resultados y recuento. Compartir columnas y filtro. |
| 2 | model/ClientOrdersModel.php 30, 120, 127, 190–191, model/PaymentsModel.php 16, model/ShopModel.php 16 | Repetición de comprobaciones de tablas opcionales. Centralizar en Database. |
| 2 | app/Controllers/Api/RestAuthController.php 10–12, 46–48, 110–112 y 126–128, RestArticlesController.php 37 y 65 | Mismo acceso al JSON y guardas POST. Mantener las respuestas propias de AJAX. |
| 2 | view/shared/Start.php 16–24, view/shop/ShopView.php 40–60 y view/client/ClientLayout.php 54–66 | Versionado repetido de recursos. Compartir la resolución de archivos. |
| 2 | public/js/forms.js 73–256, login-form.js 37–147 y shop.js 353–424 | Validación y estado de cesta repetidos. Parametrizar los requisitos y conservar las claves count y cart_count. |
| 3 | app/Controllers/Admin, public/js y README.md | Contratos incompletos, separadores y ejemplos repetidos. Documentar antes de limpiar y repetir las pruebas. |

## Resultado y límites

Las reglas de cuenta y joyas se ejecutan sin acceder a la petición desde los nuevos servicios. Los controladores deciden la navegación y los mensajes de sesión. El cálculo de líneas de pedido usa el precio almacenado, incluso si cambia la ficha de catálogo. Los formularios comparten el mismo script con modos distintos. Consulta el [mapa de funciones y ejecución](../README.md) para localizar consumidores.

Se mantuvieron las rutas, tablas, campos, códigos y nombres de API. La presentación antigua de avatares, las categorías del panel en castellano y los filtros SQL cumplen contratos diferentes a los de la ficha pública. Se mantuvieron separados. Los controladores de administración siguen coordinando varias acciones, incluida la limpieza de archivos si falla el guardado. No se retiraron plantillas por ausencia de referencias literales porque hay rutas compuestas dinámicamente. CartSidebar y CartEmpty tienen accesos explícitos. Conviene revisar las plantillas antiguas con datos de muestra antes de decidir su retirada.

El análisis estático y las pruebas no demuestran ausencia total de duplicados ni equivalencia visual. Se dejaron intactos los paquetes de terceros, el CSS compilado y sus licencias. La carpeta public/node_modules está parcialmente versionada. Su retirada y la verificación de una instalación limpia necesitan una decisión de despliegue.

## Comprobaciones automáticas

Antes y después pasaron las pruebas MVC y de recursos y las 33 respuestas HTTP. La revisión de PHP identificó bloques de documentación para 152 funciones o métodos con nombre y 19 clases. La limpieza retiró 83 bloques, incluidos dos ejemplos comentados al final de las clases. El inventario clasifica por ruta sin copiar valores de configuración.

## Verificación y revisión manual

- Ejecutar los cinco comandos del README en una instalación de pruebas. Los casos añadidos cubren límites de paginación, dinero, orden de fotos, validación, mensajes y contraseñas antiguas. La simulación de formularios no sustituye al navegador.
- Verificar en navegador el foco, avisos y captcha de acceso y registro, el cambio de contraseña con sesión recordada, el contador de favoritos y la actualización de la cesta.
- Con una base desechable, crear y editar una joya con varias fotos, rechazar stock negativo, comparar tabla y cuadrícula y comprobar la eliminación. Simular un fallo de escritura y verificar la retirada de archivos temporales.
- Contrastar pedidos con descuentos y envío, búsquedas sin resultados, orden ascendente y descendente y errores 405. Revisar la entrega real de correo por separado.
- Desplegar auth-form.js junto a ambas entradas para que la validación se cargue en orden. Los scripts de mantenimiento temporales no forman parte del proyecto.

## Cambios por archivo

La última columna cuenta los bloques retirados en la limpieza final. Los comentarios sustituidos al extraer o documentar una función quedan incluidos en el cambio de esa función. Un guion indica que no hubo una eliminación independiente.

| Archivo | Cambio y motivo | Limpieza |
| --- | --- | --- |
| README.md | Alinea los requisitos de instalación con Composer y detalla pruebas y capas. Carga la validación antes del script de entrada. | — |
| app/Controllers/Admin/AdminController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Admin/ClientsController.php | Centraliza pageCount, redirect para mantener una única regla. Documenta contratos y responsabilidades. | — |
| app/Controllers/Admin/DashboardController.php | Documenta contratos y responsabilidades. | — |
| app/Controllers/Admin/OrdersController.php | Centraliza pageCount, redirect para mantener una única regla. Documenta contratos y responsabilidades. | — |
| app/Controllers/Admin/ProductsController.php | Centraliza Jewel::gallery, Jewel::edit, pageCount para mantener una única regla. Documenta contratos y responsabilidades. | — |
| app/Controllers/Api/ApiController.php | Centraliza apiRequestBody, requireApiPost para mantener una única regla. Comparte la lectura del cuerpo JSON y la guarda POST. | — |
| app/Controllers/Api/RestArticlesController.php | Centraliza pageCount, apiRequestBody para mantener una única regla. | 1 × comentario redundante |
| app/Controllers/Api/RestAuthController.php | Centraliza requireApiPost, apiRequestBody para mantener una única regla. | — |
| app/Controllers/Auth/LoginController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Auth/LogoutController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Auth/RegisterController.php | Centraliza AccountRules::registration, redirect para mantener una única regla. | 2 × separador |
| app/Controllers/Client/AddressesController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Client/ClientController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Client/FavoritesController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Client/OrdersController.php | Centraliza pageCount para mantener una única regla. | — |
| app/Controllers/Client/PaymentsController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Client/PreferencesController.php | Centraliza redirect para mantener una única regla. | — |
| app/Controllers/Client/SettingsController.php | Centraliza AccountRules::profile, redirect, AccountRules::changePassword para mantener una única regla. | — |
| app/Controllers/Shop/ProductController.php | Centraliza Jewel::category, Jewel::gallery, Jewel::related para mantener una única regla. | — |
| app/Controllers/Shop/ShopController.php | Centraliza redirect para mantener una única regla. | — |
| app/Helpers/Format.php | Centraliza Format::price para mantener una única regla. Prepara campos de tabla, cuadrícula y avatar antiguo. Documenta contratos y responsabilidades. | 1 × comentario redundante |
| app/Helpers/FunctionsHelper.php | Centraliza assetVersion, pageCount para mantener una única regla. Comparte el tamaño de página y la versión de recursos. Documenta contratos y responsabilidades. | — |
| app/Helpers/View.php | Documenta contratos y responsabilidades. | — |
| app/Services/AccountRules.php | Separa las reglas de alta, perfil y credenciales de las peticiones. Documenta contratos y responsabilidades. | — |
| app/Services/Cart.php | Documenta contratos y responsabilidades. | — |
| app/Services/Catalog.php | Centraliza pageCount para mantener una única regla. | — |
| app/Services/Jewel.php | Separa la clasificación, las fotos, la selección y la edición de fichas. Documenta contratos y responsabilidades. | — |
| app/Services/LoginAttempts.php | Documenta contratos y responsabilidades. | — |
| app/Services/PasswordRecovery.php | Documenta contratos y responsabilidades. | — |
| app/Services/Recaptcha.php | Documenta contratos y responsabilidades. | — |
| app/Services/RememberMe.php | Documenta contratos y responsabilidades. | — |
| config/Database.php | Consulta las tablas opcionales en un único punto. Documenta contratos y responsabilidades. | 1 × ejemplo de código comentado |
| index.php | Elimina ruido en la lectura. | 10 × separador |
| lib/JwtHandler.php | Documenta contratos y responsabilidades. | 1 × ejemplo de código comentado |
| model/AddressesModel.php | Centraliza Database::hasTable para mantener una única regla. | — |
| model/AdminDashboardModel.php | Centraliza Database::hasTable para mantener una única regla. Documenta contratos y responsabilidades. | — |
| model/AdminOrdersModel.php | Centraliza Database::hasTable para mantener una única regla. | — |
| model/ApiArticleModel.php | Centraliza articleOrdering, apiArticleSearch para mantener una única regla. Documenta contratos y responsabilidades. | — |
| model/ArticleModel.php | Centraliza articleOrdering para mantener una única regla. Documenta contratos y responsabilidades. | 1 × comentario redundante |
| model/CatalogModel.php | Centraliza articleOrdering para mantener una única regla. Documenta contratos y responsabilidades. | — |
| model/ClientOrdersModel.php | Centraliza Database::hasTable, pageCount para mantener una única regla. Calcula el importe por línea al recuperar el pedido. | — |
| model/PaymentsModel.php | Centraliza Database::hasTable para mantener una única regla. | — |
| model/ShopModel.php | Centraliza Database::hasTable para mantener una única regla. | — |
| public/build-css.cjs | Documenta contratos y responsabilidades. | — |
| public/js/account.js | Documenta contratos y responsabilidades. | — |
| public/js/admin-jewel.js | Documenta contratos y responsabilidades. | — |
| public/js/auth-form.js | Centraliza initAuthForm para mantener una única regla. Unifica validación, avisos y foco sin exigir complejidad al iniciar sesión. Documenta contratos y responsabilidades. | 6 × separador, 3 × comentario redundante |
| public/js/contact.js | Documenta contratos y responsabilidades. | — |
| public/js/forms.js | Centraliza initAuthForm para mantener una única regla. | — |
| public/js/login-form.js | Centraliza initAuthForm para mantener una única regla. | — |
| public/js/pages.js | Documenta contratos y responsabilidades. | — |
| public/js/shop-catalog.js | Documenta contratos y responsabilidades. | 2 × separador |
| public/js/shop-drawers.js | Documenta contratos y responsabilidades. | 4 × separador |
| public/js/shop.js | Centraliza syncCart para mantener una única regla. Documenta contratos y responsabilidades. | 14 × separador, 2 × comentario redundante |
| tests/auth-form.mjs | Prueba ambos modos y sus mensajes en un DOM simulado. Carga la validación antes del script de entrada. Documenta contratos y responsabilidades. | — |
| tests/http.mjs | Documenta contratos y responsabilidades. | — |
| tests/mvc.php | Carga los helpers en la prueba aislada y documenta fallos. Documenta contratos y responsabilidades. | — |
| tests/rules.php | Verifica reglas de cuenta, galería, precios, paginación, presentación y SQL sin persistir cambios. | — |
| view/admin/AdminDashboard.php | Centraliza Format::price para mantener una única regla. | — |
| view/admin/AdminLayout.php | Centraliza assetVersion para mantener una única regla. | 1 × caché explicada en assetVersion, 1 × rótulo HTML o referencia antigua |
| view/admin/AdminOrders.php | Centraliza Format::price para mantener una única regla. | — |
| view/admin/AdminProductsDetail.php | Centraliza Format::price para mantener una única regla. | — |
| view/admin/AdminProductsGrid.php | Centraliza Format::adminProduct para mantener una única regla. | — |
| view/admin/AdminProductsTable.php | Centraliza Format::adminProduct para mantener una única regla. | — |
| view/client/Addresses.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/client/Cart.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/client/CartEmpty.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/client/CartSidebar.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/client/ClientAddresses.php | Elimina ruido en la lectura. | 1 × rótulo HTML o referencia antigua |
| view/client/ClientCart.php | Centraliza Format::price para mantener una única regla. | — |
| view/client/ClientDashboard.php | Centraliza Format::price para mantener una única regla. | — |
| view/client/ClientFavorites.php | Elimina ruido en la lectura. | 1 × rótulo HTML o referencia antigua |
| view/client/ClientLayout.php | Centraliza assetVersion para mantener una única regla. | 2 × caché explicada en assetVersion |
| view/client/ClientOrderDetail.php | Centraliza Format::price para mantener una única regla. Presenta el importe histórico ya calculado. | 1 × rótulo HTML o referencia antigua |
| view/client/ClientOrders.php | Elimina ruido en la lectura. | 1 × rótulo HTML o referencia antigua |
| view/client/ClientPayments.php | Elimina ruido en la lectura. | 1 × rótulo HTML o referencia antigua |
| view/client/ClientSettings.php | Elimina ruido en la lectura. | 1 × rótulo HTML o referencia antigua |
| view/client/Favorites.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/client/Orders.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/client/Payments.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/client/Shop.php | Centraliza Format::legacyViewer para mantener una única regla. | — |
| view/login/ForgotPasswordView.php | Elimina ruido en la lectura. | 3 × rótulo HTML o referencia antigua |
| view/login/LoginView.php | Centraliza assetVersion para mantener una única regla. Carga la validación antes del script de entrada. | 1 × caché explicada en assetVersion, 5 × rótulo HTML o referencia antigua |
| view/login/ResetPasswordView.php | Elimina ruido en la lectura. | 3 × rótulo HTML o referencia antigua |
| view/public/contacto.php | Centraliza assetVersion para mantener una única regla. | 1 × caché explicada en assetVersion |
| view/register/RegisterView.php | Centraliza assetVersion para mantener una única regla. Carga la validación antes del script de entrada. | 1 × caché explicada en assetVersion, 4 × rótulo HTML o referencia antigua |
| view/shared/AccountAssets.php | Centraliza assetVersion para mantener una única regla. | 1 × caché explicada en assetVersion |
| view/shared/Start.php | Centraliza assetVersion para mantener una única regla. | 1 × caché explicada en assetVersion |
| view/shop/ProductView.php | Centraliza assetVersion para mantener una única regla. | 1 × caché explicada en assetVersion |
| view/shop/ShopView.php | Centraliza assetVersion para mantener una única regla. | 1 × caché explicada en assetVersion, 3 × rótulo HTML o referencia antigua |
