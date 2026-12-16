# ProjectCiro

Tienda de joyería en PHP y MariaDB. Incluye catálogo, cuenta de cliente, administración y API JSON. La interfaz está en catalán y castellano.

Demo: [Enllaç](https://projectciro-production-c5423edf.up.railway.app/)

## Credenciales de acceso

| Rol | Correo electrónico | Contraseña |
| :--- | :--- | :--- |
| **Cliente** | `julio@ciro.com` | `123456` |
| **Administrador** | `admin@ciro.com` | `123456` |


## Dónde empezar

- [Guía MVC](docs/MVC.md) explica el recorrido de una petición, los datos de cada pantalla y cómo añadir una sección.
- [Mapa del código](docs/Mapa.md) enumera los puntos de entrada, modelos, servicios y recursos de interfaz.
- [Pruebas locales](tests/mvc.php) comprueban las capas sin iniciar la web.
- [Pruebas HTTP](tests/http.mjs) recorren el sitio y la API con una sesión de carrito independiente.

## Ejecutar en XAMPP

1. Coloca la carpeta en `C:\xampp\htdocs\ProjectCiro` e inicia Apache y MariaDB. Usa PHP 8.2 o posterior con PDO MySQL, mbstring y fileinfo. Activa las reglas de reescritura para las rutas de la API.
2. Configura `config/.env` con las claves `HOST`, `DBNAME`, `USER` y `PASS`. Para una instalación nueva, usa el nombre de base de datos que aparece en `config/db_schema.sql` y `config/db_seed.sql`. Si lo cambias, revisa también las instrucciones SQL de creación y selección.
3. Abre [la portada local](http://localhost/ProjectCiro/). En una instalación vacía, `Database::inicialize()` ejecuta el esquema y los datos iniciales. En una existente comprueba las columnas de joyas y preferencias. No vuelvas a cargar los datos de ejemplo sobre una tienda en uso.
4. Abre [la tienda](http://localhost/ProjectCiro/index.php?action=shop) y [el estado de la API](http://localhost/ProjectCiro/api/health).

Los estilos compilados están en `public/src/output.css`. Si añades clases de Tailwind, ejecuta desde `public/` los comandos `npm ci` y `npm run build:css`. Las hojas de `public/css/` se sirven directamente.

## Configuración por entorno

- **Correo.** En local, sin `APP_URL` y con acceso por loopback, las solicitudes de recuperación se guardan en la subcarpeta `ProjectCiro-mail` del directorio temporal de PHP. Para correo real configura `APP_URL` con la URL HTTPS de la tienda sin `index.php`, `MAIL_FROM` y el transporte de `mail()`. El formulario de contacto tiene un flujo independiente y todavía responde 503 al enviar.
- **reCAPTCHA.** Consulta `config/recaptcha.example.ini` para configurar las claves propias del dominio. No publiques los secretos ni actives la configuración de prueba en producción.
- **Imágenes.** Conserva `public/images/jewels/` al desplegar. El usuario de PHP necesita poder escribir en esa carpeta. La galería guarda las rutas de los archivos.
- **Datos.** Las comprobaciones de columnas pueden requerir permisos de modificación del esquema. Haz copia de la base de datos antes de desplegar una actualización. Conserva los archivos de configuración privados fuera de Git.

## Comprobar cambios

Desde la raíz, en PowerShell con XAMPP y Node.js 22 o posterior instalado, ejecuta:

```powershell
C:\xampp\php\php.exe tests/mvc.php
C:\xampp\php\php.exe tests/assets.php
C:\xampp\php\php.exe tests/rules.php
node tests/auth-form.mjs
node tests/http.mjs

## Arquitectura y mantenimiento

ProjectCiro es una tienda de joyas con catálogo público, cuenta de cliente, panel de administración y API. Composer declara los requisitos de PHP. El cargador de index.php resuelve las clases App sin instalar paquetes de Composer.

| Ruta | Responsabilidad |
| --- | --- |
| index.php y config/routes.php | Iniciar la petición y seleccionar el controlador. |
| app/Controllers | Leer la petición, comprobar permisos y decidir entre una vista, una redirección y una respuesta JSON. |
| model | Consultar y modificar datos mediante PDO. |
| app/Services | Aplicar reglas de cuenta, tienda, autenticación y cesta. |
| view y app/Helpers | Preparar HTML, formatos y plantillas. |
| public | Servir scripts, imágenes y estilos. El CSS se compila desde src/styles.css. |
| lib y config | Gestionar JWT, conexión y configuración. |
| tests y docs | Recoger pruebas, decisiones e inventario. |

### Funciones reutilizables

| Función | Dónde se usa y por qué |
| --- | --- |
| Jewel::gallery, category, related y edit | Detalle y administración comparten el orden de las fotos. La tienda clasifica fichas antiguas por título y el panel valida precio, stock y medidas. |
| AccountRules::registration, profile y changePassword | Registro y configuración. El alta acumula errores y el cambio de contraseña devuelve el primero. |
| articleOrdering y apiArticleSearch | Catálogo y API limitan las columnas SQL. La lista y el recuento de la API comparten el mismo filtro. |
| Database::hasTable | Pedidos, direcciones, pagos y estadísticas admiten instalaciones con tablas opcionales. |
| pageCount, assetVersion y redirect | Los listados, recursos versionados y redirecciones finales comparten el mismo cálculo o respuesta. La API admite cero páginas. |
| Format::price, adminProduct y legacyViewer | Las vistas mantienen precios, datos de las joyas y avatares coherentes con cada panel. |
| apiRequestBody y requireApiPost | Artículos y autenticación comparten la lectura de JSON. Los métodos no admitidos en autenticación siguen devolviendo 405. |
| initAuthForm y syncCart | Registro y acceso cargan antes auth-form.js. La cesta actualiza estado y contador tras cada operación. |

Las pruebas de reglas y formularios funcionan sin servidor. La prueba HTTP necesita una instalación local y admite la URL base con barra final como argumento. Usa una base de pruebas para validar altas, pedidos y cambios de contraseña.

Consulta la [auditoría](docs/AUDITORIA-MVC.md) y el [inventario inicial](docs/INVENTARIO-MVC.md).
"# CiroProject" 
"# CiroProject" 
