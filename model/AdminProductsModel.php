<?php
// Operaciones sobre una joya por su ID. require_once evita repetir la
// carga.
require_once __DIR__ . '/ArticleModel.php';

/**
 * Busca joyas para administración, incluidas las ocultas en la tienda.
 * El recuento y el listado usan el mismo filtro. Solo el listado lleva LIMIT,
 * de modo que el controlador puede calcular cuántas páginas ofrecer.
 *
 * @param int $page Página solicitada.
 * @param int $perPage Registros por página.
 * @param string $search Texto de búsqueda, vacío para omitir el filtro.
 * @return array{0:array,1:int} Par [joyas de la página, total de coincidencias].
 */
function listAdminProducts(int $page, int $perPage, string $search): array
{
    $where = '';
    $params = [];
    if ($search !== '') {
        // Cada aparición del término necesita su propio marcador en las consultas preparadas de MySQL.
        $where = "WHERE titol LIKE :search_title OR cos LIKE :search_body";
        $params[':search_title'] = "%{$search}%";
        $params[':search_body'] = "%{$search}%";
    }

    $pdo = Database::getConnection();
    $total = 0;
    $products = [];

    if ($pdo) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles {$where}");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->execute();
        // El recuento solo devuelve un dato. Leer la primera columna permite paginar sin recuperar todas
        // las fichas.
        $total = (int)$stmt->fetchColumn();

        // OFFSET indica cuántas filas saltar. Con 20 por página, la página 3 empieza tras 40 filas.
        $offset = ($page - 1) * $perPage;
        $stmt = $pdo->prepare("SELECT * FROM articles {$where} ORDER BY id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll();
    }
    return [$products, $total];
}

/**
 * Devuelve la ficha completa para editarla o false si no se pudo recuperar.
 *
 * @param int $id Identificador del registro.
 * @return array|false Ficha o false si no se encuentra.
 */
function adminProductById(int $id): array|false
{
    $pdo = Database::getConnection();
    if (!$pdo) return false;
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = :id");
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $product = $stmt->fetch();
    return $product;
}

// La portada sigue en imatge para que carrito, pedidos y catálogo compartan la misma foto.
/**
 * El ID cero indica alta. Las fotos llegan en el orden elegido en el formulario y la primera actúa como portada.
 *
 * @param int $id ID de la joya o 0 para crear una nueva.
 * @param array $product Datos de la ficha, como titol, cos, preu, stock, categoria, diametres, material y pedra.
 * @param array $photos Fotos en orden, por ejemplo ['portada.jpg', 'detalle.jpg'].
 * @return void
 */
function saveAdminJewel(int $id, array $product, array $photos): void
{
    // Cada signo de interrogación se corresponde con el valor de la misma posición en $values.
    $fields = 'titol=?, cos=?, preu=?, stock=?, categoria=?, diametres=?, material=?, pedra=?, imatge=?, galeria=?';
    $values = [$product['titol'], $product['cos'], $product['preu'], $product['stock'],
        $product['categoria'], $product['diametres'], $product['material'], $product['pedra'], $photos[0] ?? '',
        json_encode(array_slice($photos, 1), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES)];
    // Solo el alta fija la fecha de creación. Al editar, el último parámetro
    // identifica la fila que se debe actualizar y se mantiene la fecha original.
    $sql = $id ? "UPDATE articles SET $fields WHERE id=?" : "INSERT INTO articles SET creada_el=NOW(), $fields";
    if ($id) $values[] = $id;
    Database::getConnection()->prepare($sql)->execute($values);
}
