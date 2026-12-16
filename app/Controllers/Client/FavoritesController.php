<?php
// Prepara las joyas guardadas por el cliente. Los cambios desde el corazón de la tienda pasan por Api/WishlistController.php.

// Carga las consultas para la relación entre usuarios y joyas favoritas.
require_once __DIR__ . '/../../../model/FavoritesModel.php';
// El catálogo público filtra las joyas por disponibilidad.
require_once __DIR__ . '/../../../model/CatalogModel.php';
// Una joya agotada no impide añadir las demás al pulsar «Afegir totes».
$addFavorite = static function (int $id): bool {
    try {
        // Reutilizar la operación de la cesta aplica las mismas reglas de cantidad al comprar desde
        // favoritos.
        \App\Services\Cart::add($id);
        return true;
    } catch (DomainException $e) {
        return false;
    }
};

$userId = (int) $_SESSION['user_id'];
$sessionIds = clientFavoriteIds($userId);


// Accions reals del panell (el CSRF ja es valida a ClientController)
$favAction = (string) ($_POST['fav_action'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($favAction, ['remove', 'add', 'add_all'], true)) {
    if ($favAction === 'remove') {
        $articleId = (int) ($_POST['article_id'] ?? 0);
        if ($articleId > 0) {
            persistWishlistItem($userId, $articleId, false);
            $_SESSION['wishlist'] = array_values(array_diff(
                array_map('intval', $_SESSION['wishlist'] ?? []),
                [$articleId]
            ));
            $_SESSION['client_flash'] = ['type' => 'success', 'message' => 'Article eliminat de la llista de preferits.'];
        }
        redirect('index.php?action=client&client_page=favorites');
    }

    if ($favAction === 'add') {
        $articleId = (int) ($_POST['article_id'] ?? 0);
        if ($addFavorite($articleId)) {
            $_SESSION['client_flash'] = ['type' => 'success', 'message' => 'Article afegit a la cistella.'];
        } else {
            $_SESSION['client_flash'] = ['type'=>'error', 'message'=>'No hi ha prou estoc.'];
        }
        redirect('index.php?action=client&client_page=favorites');
    }

    if ($favAction === 'add_all') {
        $allIds = $sessionIds;
        $added = 0;
        foreach ($allIds as $articleId) {
            if ($addFavorite((int) $articleId)) {
                $added++;
            }
        }
        $_SESSION['client_flash'] = [
            'type' => $added > 0 ? 'success' : 'error',
            'message' => $added > 0
                ? $added . ' article' . ($added === 1 ? '' : 's') . ' afegit' . ($added === 1 ? '' : 's') . ' a la cistella.'
                : 'No hi havia cap article per afegir a la cistella.',
        ];
        redirect('index.php?action=client&client_page=' . ($added > 0 ? 'cart' : 'favorites'));
    }
}
$favorites = wishlistArticles($sessionIds);
$favoritesCount = count($favorites);

return compact('favorites', 'favoritesCount');
