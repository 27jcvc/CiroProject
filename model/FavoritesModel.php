<?php
// Relaciona una cuenta con los artículos guardados. La lista de ID sirve para marcar corazones y la consulta de artículos aporta los datos para las tarjetas.
// El catálogo público filtra las joyas por disponibilidad.
require_once __DIR__ . '/CatalogModel.php';

// La sesión es una copia para la cabecera. Nunca se reinsertan favoritos desde una copia antigua.
/**
 * Consulta los favoritos guardados.
 *
 * @param int $userId ID de la cuenta.
 * @return array Lista de identificadores de joyas.
 */
function clientFavoriteIds(int $userId): array
{
    $stmt = Database::getConnection()->prepare('SELECT f.article_id FROM favoritos f
        JOIN articles a ON a.id=f.article_id WHERE f.usuari_id=? AND a.disponible=1
        ORDER BY f.created_at DESC, f.id DESC');
    $stmt->execute([$userId]);
    // Normalizar los ID a enteros evita que una comparación estricta distinga entre 7 y la cadena "7".
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * El estado final se puede repetir sin duplicar la pareja de usuario y artículo.
 *
 * @param int $userId ID de la cuenta.
 * @param int $articleId ID de la joya.
 * @param bool $add true para añadir y false para retirar.
 * @return void
 */
function persistWishlistItem(int $userId, int $articleId, bool $add): void
{
    $sql = $add
        ? 'INSERT INTO favoritos (usuari_id, article_id) SELECT ?, id FROM articles WHERE id=? AND disponible=1 ON DUPLICATE KEY UPDATE article_id=VALUES(article_id)'
        : 'DELETE FROM favoritos WHERE usuari_id=? AND article_id=?';
    Database::getConnection()->prepare($sql)->execute([$userId, $articleId]);
}

/**
 * Recupera las joyas disponibles en una consulta y respeta el orden de los identificadores recibidos.
 *
 * @param array $wishlist Identificadores favoritos en orden, por ejemplo [12, 5].
 * @return array Joyas encontradas.
 */
function wishlistArticles(array $wishlist): array
{
    if (!$wishlist) return [];
    $marks = implode(',', array_fill(0, count($wishlist), '?'));
    $stmt = Database::getConnection()->prepare("SELECT id, titol, preu, stock, imatge FROM articles WHERE disponible=1 AND id IN ($marks)");
    $stmt->execute($wishlist);
    $rows = array_column(catalogPhotos($stmt->fetchAll()), null, 'id');
    $ordered = [];
    foreach ($wishlist as $id) {
        if (isset($rows[$id])) $ordered[] = $rows[$id];
    }
    return $ordered;
}
