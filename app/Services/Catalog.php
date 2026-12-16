<?php
// Prepara una página de resultados. El controlador solicita la página y CatalogModel se encarga de consultar los artículos que cumplen los filtros.
namespace App\Services;

// El catálogo público filtra las joyas por disponibilidad.
require_once __DIR__ . '/../../model/CatalogModel.php';

/** La página inicial y las búsquedas AJAX comparten el cálculo de límites y filtros. */
final class Catalog
{
    /**
     * Ajusta los límites y calcula la página que se puede mostrar.
     *
     * @param array $input Parámetros de consulta, por ejemplo ['page' => 2, 'limit' => 6].
     * @return array Claves articles y pagination con page, limit, total y pages.
     */
    public static function page(array $input): array
    {
        // Los límites mantienen el tamaño de página entre 1 y 50 incluso cuando se pide el catálogo
        // directamente por URL.
        $limit = min(50, max(1, (int) ($input['limit'] ?? 12)));
        $text = static fn(string $key, string $fallback): string =>
            is_string($input[$key] ?? null) ? $input[$key] : $fallback;
        $search = $text('search', '');
        $category = $text('category', 'all');
        $min = max(0, (float) ($input['price_min'] ?? 0));
        $max = (float) ($input['price_max'] ?? 0);
        if ($max <= 0) $max = PHP_FLOAT_MAX;

        $total = getTotalArticlesFiltered($search, $min, $max, $category);
        $pages = pageCount($total, $limit, 0);
        $page = max(1, min((int) ($input['page'] ?? 1), $pages));
        $articles = $total ? getArticlesFiltered(
            $limit, ($page - 1) * $limit, $search, $text('sort', 'id'),
            $text('order', 'DESC'), $min, $max, $category
        ) : [];

        return ['articles' => $articles, 'pagination' => compact('page', 'limit', 'total', 'pages')];
    }
}
