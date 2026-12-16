<?php
// Utilidades compartidas para escapar texto HTML y redirigir después de procesar formularios.
/**
 * Sanitiza salida HTML para prevenir XSS
 * Uso: echo e($variable);
 *
 * @param mixed $value Valor que se insertará en el HTML.
 * @return string Texto escapado.
 */
function e(mixed $value): string
{
    // Si un título contiene < o comillas, se muestran como texto y no alteran el HTML.
    // ENT_SUBSTITUTE sustituye los caracteres que no se pueden interpretar como UTF-8.
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirección segura con PRG (Post-Redirect-Get)
 *
 * @param string $url Destino de la redirección.
 * @param int $statusCode Código HTTP de redirección, por ejemplo 302.
 * @return never Finaliza la petición.
 */
function redirect(string $url, int $statusCode = 302): never
{
    // Location indica el destino al navegador. exit evita que PHP siga ejecutando
    // el controlador actual mientras el navegador prepara la siguiente petición.
    header('Location: ' . $url, true, $statusCode);
    exit;
}

/**
 * La fecha del archivo cambia al publicar una versión nueva. Se añade a la URL para que el navegador actualice su copia.
 *
 * @param string $path Ruta relativa a public, por ejemplo css/site.css.
 * @return int|false Fecha Unix o false si el archivo no se puede consultar.
 */
function assetVersion(string $path): int|false
{
    // La fecha de modificación cambia la URL del recurso al editarlo y permite reutilizar la caché
    // entre cambios.
    return filemtime(dirname(__DIR__, 2) . '/public/' . $path);
}

/**
 * Un listado vacío conserva la página 1 en el panel. La API pide un mínimo de 0 para indicar que no hay resultados.
 *
 * @param int $total Número de resultados.
 * @param int $perPage Resultados por página, siempre positivo.
 * @param int $minimum Mínimo de páginas que admite el consumidor.
 * @return int Páginas necesarias para el listado.
 * @throws DivisionByZeroError Si el tamaño de página es cero.
 */
function pageCount(int $total, int $perPage, int $minimum = 1): int
{
    return max($minimum, (int) ceil($total / $perPage));
}
