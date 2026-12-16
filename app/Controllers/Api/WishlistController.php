<?php
// Gestiona los favoritos de la cuenta activa. La interfaz utiliza los identificadores devueltos para actualizar los corazones.
if (empty($_SESSION['user_id'])) {
    // El estado 401 permite que la interfaz pida iniciar sesión sin tener que interpretar el texto
    // traducido del aviso.
    ajaxError('Inicia sessió per guardar els teus preferits.', 401, ['code' => 'auth_required']);
}
$userId = (int) $_SESSION['user_id'];
if ($action === 'wishlist_toggle') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') ajaxError('Mètode no permès', 405);
    $id = filter_var($_POST['article_id'] ?? '', FILTER_VALIDATE_INT);
    if (!$id) ajaxError('Identificador d’article no vàlid', 400);
    if (!getArticleByIdApi($id)) ajaxError('Article no trobat', 404);

    // Los botones actuales indican el estado final. Los clientes antiguos solo envían el ID.
    $added = match ($_POST['desired'] ?? null) {
        'add' => true,
        'remove' => false,
        null => !in_array($id, clientFavoriteIds($userId), true),
        default => ajaxError('Operació no vàlida', 400),
    };
    persistWishlistItem($userId, $id, $added);
    $wishlist = $_SESSION['wishlist'] = clientFavoriteIds($userId);
    ajaxSuccess([
        'wishlist' => $wishlist, 'count' => count($wishlist), 'added' => $added,
    ], $added ? 'Afegit a preferits' : 'Eliminat de preferits');
}

$ids = $_SESSION['wishlist'] = clientFavoriteIds($userId);
$articles = wishlistArticles($ids);
ajaxSuccess(['wishlist' => $articles, 'count' => count($articles), 'ids' => $ids]);
