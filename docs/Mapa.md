# Mapa del código de Ciro

Usa el nombre de la pantalla para localizar el controlador antes de editar una plantilla. Las rutas cortas de la tabla son relativas a [app/Controllers](../app/Controllers/), [model](../model/) y [view](../view/).

## Pantallas y operaciones

| Entrada | Controlador | Modelo o servicio | Plantilla |
|---|---|---|---|
| Inicio y contacto | PublicController | Sin consulta de catálogo | main/index, public/contacto |
| Errores HTTP | ErrorController | Código HTTP y descripción | public/error |
| Tienda | Shop/ShopController | Catalog, CatalogModel, ShopModel, AccountModel | shop/ShopView, shop/ArticlesPage |
| Ficha de joya | Shop/ProductController | CatalogModel, AccountModel | shop/ProductView |
| Acceso | Auth/LoginController | LoginAttempts, Recaptcha, UserModel, UserSession, RememberMe | login/LoginView |
| Registro | Auth/RegisterController | UserModel, UserSession, RememberMe | register/RegisterView |
| Cierre de sesión | Auth/LogoutController | RememberMe | Redirección a inicio |
| Recuperación | Auth/ForgotPasswordController | PasswordRecovery, UserModel, AccountModel | login/ForgotPasswordView, login/ResetPasswordView |
| Pedidos y detalle | Client/OrdersController, Client/OrderDetailController | ClientOrdersModel | client/ClientOrders, client/ClientOrderDetail |
| Favoritos | Client/FavoritesController | FavoritesModel, Cart | client/ClientFavorites |
| Carrito | Client/CartController | Cart, CartModel | client/ClientCart |
| Direcciones | Client/AddressesController | AddressesModel, AccountModel | client/ClientAddresses |
| Métodos de pago | Client/PaymentsController | PaymentsModel | client/ClientPayments |
| Ajustes y preferencias | Client/SettingsController, Client/PreferencesController | AccountModel | client/ClientSettings, client/ClientPreferences |
| Administración | Admin/DashboardController | AdminDashboardModel | admin/AdminDashboard |
| Clientes y pedidos | Admin/ClientsController, Admin/OrdersController | AdminClientsModel, AdminOrdersModel | admin/AdminClients, admin/AdminOrders |
| Listado de joyas | Admin/ProductsController | AdminProductsModel | admin/AdminProducts, AdminProductsGrid, AdminProductsTable |
| Crear, editar, consultar o eliminar | Admin/ProductsController | JewelPhotos, AdminProductsModel, ArticleModel, ArticlePhotosModel | admin/AdminProductsNew, AdminProductsDetail, AdminProductsDelete |

Los módulos de cliente y administración se seleccionan desde [ClientController](../app/Controllers/Client/ClientController.php) y [AdminController](../app/Controllers/Admin/AdminController.php). El primero recibe `client_page`. El segundo recibe `admin_page`. El paginador común de administración es `view/admin/AdminPagination.php`.

## Dónde cambiar una regla

- **Ordenación y tallas.** [shop_orders.php](../config/shop_orders.php) define etiqueta, columna y dirección. [ring_sizes.php](../config/ring_sizes.php) contiene diámetros en milímetros. Comprueba también las columnas admitidas en el modelo.
- **Fotos.** [ArticlePhotosModel](../model/ArticlePhotosModel.php) compara identificadores y revisa galerías. [JewelPhotos](../app/Services/JewelPhotos.php) controla los archivos subidos. [CatalogModel](../model/CatalogModel.php) elige qué ficha conserva la foto en duplicados antiguos. El resto de joyas se mantiene visible.
- **Artículo.** [Article](../model/Article.php) representa una tarjeta. [ArticleModel](../model/ArticleModel.php) conserva las operaciones básicas. El alta administrativa con galería usa [AdminProductsModel](../model/AdminProductsModel.php). [ApiArticleModel](../model/ApiArticleModel.php) gestiona el listado y la actualización parcial de la API.
- **Carrito.** [Cart](../app/Services/Cart.php) valida existencias y normaliza cantidades. La clave de cada línea es el ID del artículo. [CartModel](../model/CartModel.php) calcula el resumen de la cuenta usando los precios actuales. El pedido y su detalle se consultan por usuario en [ClientOrdersModel](../model/ClientOrdersModel.php).
- **Sesiones.** [UserSession](../app/Services/UserSession.php) establece identidad y tiempos. [RememberMe](../app/Services/RememberMe.php) gestiona el selector, validador y cookie de 30 días. [LoginAttempts](../app/Services/LoginAttempts.php) decide cuándo exigir el reto. [Recaptcha](../app/Services/Recaptcha.php) hace la verificación.
- **Contraseñas.** [PasswordRecovery](../app/Services/PasswordRecovery.php) compone el correo. [UserModel](../model/UserModel.php) crea y verifica el enlace. [AccountModel](../model/AccountModel.php) consume el enlace y actualiza la contraseña dentro de la misma transacción.
- **Datos de presentación.** [Format](../app/Helpers/Format.php) da formato a importes e iniciales. [View](../app/Helpers/View.php) recibe los campos comunes de la sesión y aísla los datos de las plantillas. [FunctionsHelper](../app/Helpers/FunctionsHelper.php) conserva utilidades generales de validación, escape y URL.

## Peticiones JSON

| Punto de entrada | Operaciones |
|---|---|
| [AjaxController](../app/Controllers/Api/AjaxController.php) | `articles_filter`, `user_profile`, `product_toggle_available` y selección de operaciones de carrito y favoritos |
| [CartController](../app/Controllers/Api/CartController.php) | `cart_get`, `cart_add`, `cart_update`, `cart_remove`, `cart_clear` |
| [WishlistController](../app/Controllers/Api/WishlistController.php) | `wishlist_get` y `wishlist_toggle`. El botón indica si desea añadir o quitar |
| [ApiController](../app/Controllers/Api/ApiController.php) | Respuestas comunes, identidad JWT, permisos, `/api/health` y rutas REST |
| [RestArticlesController](../app/Controllers/Api/RestArticlesController.php) | `/api/articles` y `/api/articles/{id}` |
| [RestAuthController](../app/Controllers/Api/RestAuthController.php) | Acceso, registro, usuario actual, cierre, renovación y recuperación bajo `/api/auth/` |

[JwtHandler](../lib/JwtHandler.php) gestiona los tokens de la API. El inicio de sesión web usa la sesión de PHP.

## Interfaz

| Archivos | Responsabilidad |
|---|---|
| `view/shared/Start.php`, `Header.php`, `End.php` | Estructura común, navegación y pie de las páginas públicas |
| `AccountMenu.php`, `AccountAssets.php`, `public/js/account.js`, `public/css/account.css` | Desplegable de cuenta y colocación dentro de la ventana |
| `CommerceActions.php`, `Drawers.php`, `public/css/commerce.css` | Botones, insignias, paneles laterales y avisos de acceso |
| `public/js/shop.js`, `public/css/shop.css` | Filtros, paginación, tarjetas, avisos y peticiones AJAX |
| `public/js/product.js`, `public/css/site.css` | Galería, cantidad y acciones en la ficha. La hoja también contiene el diseño general |
| `public/js/contact.js` | Selector de tipo de consulta, campos y nombre del archivo adjunto |
| `public/js/login-form.js`, `forms.js`, `public/css/auth.css` | Formularios de acceso y registro. El servidor repite la validación |
| `public/js/admin-jewel.js`, `public/css/admin-jewel.css` | Previsualización, selección de fotos y diámetros en el editor |
| `public/js/pages.js`, `public/css/settings.css` | Interruptores del panel y navegación adaptable en ajustes |
| `public/src/styles.css`, `public/src/output.css` | Entrada de Tailwind y salida compilada respectivamente |

## Compatibilidad y archivos anteriores

- `model/ArticleClass.php` mantiene el punto de carga antiguo. El código activo requiere los módulos separados.
- `app/Controllers/Auth/AuthController.php` y `view/Utils.php` conservan funciones anteriores. Las rutas actuales de autenticación apuntan directamente a cada controlador.
- `client_page=dashboard` redirige a pedidos. `client_page=shop` redirige al catálogo. Las páginas `cart_empty` y `cart_sidebar` son demostraciones históricas que todavía tienen ruta.
- El panel usa las plantillas `view/client/Client*.php`. Las dos demostraciones se cargan directamente desde `CartEmpty.php` y `CartSidebar.php`.
- Las antiguas páginas públicas `home_publicacions`, `home_productes` y `tienda_favoritos_login` tienen alias en el enrutador. Cambia las vistas activas de inicio y tienda.
- `config/product_gallery.sql` es la migración manual de galería. El esquema completo está en `db_schema.sql`. El arranque revisa las columnas que faltan en instalaciones existentes.

[Volver a la guía MVC](MVC.md) · [Instalación y pruebas](../README.md)
