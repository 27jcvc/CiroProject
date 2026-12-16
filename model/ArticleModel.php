<?php
// Conexión PDO compartida por los modelos.
require_once __DIR__ . '/../config/Database.php';
// Carga la clase que representa una joya con su identificador, nombre, precio y demás datos.
require_once __DIR__ . '/Article.php';
// Carga las consultas para las imágenes que ya pertenecen a otras joyas.
require_once __DIR__ . '/ArticlePhotosModel.php';

// Operaciones de escritura y consultas por ID. Los listados filtrados están en CatalogModel.
// Inserta un artículo nuevo mediante una consulta preparada con bindParam.
// El alta devuelve el ID generado para poder recuperar la ficha. Si se omiten stock y disponibilidad, la joya se publica con cero unidades.
/**
 * Inserta una joya en el catálogo.
 *
 * @param string $titol Nombre de la joya, por ejemplo Anell.
 * @param string $cos Descripción de la joya.
 * @param float $preu Precio unitario en euros, por ejemplo 49.90.
 * @param string $imatge Ruta de la foto principal.
 * @param int $stock Existencias en unidades.
 * @param bool $disponible Indicador de disponibilidad, 1 para disponible y 0 para oculta.
 * @return int|false ID generado o false si falla.
 */
function addArticle(string $titol, string $cos, float $preu = 0.0, string $imatge = '', int $stock = 0, bool $disponible = true): int|false
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // Comprobar la foto antes de insertar permite detectar una imagen ya asignada antes de guardar el
    // artículo.
    if (articlePhotoTaken($imatge)) return false;

    // Usa parámetros enlazados con bindParam para separar los datos del texto SQL.
    $stmt = $connexio->prepare(
        'INSERT INTO articles (titol, cos, preu, imatge, disponible, stock, creada_el) VALUES (:titol, :cos, :preu, :imatge, :disponible, :stock, NOW())'
    );

    $disponibleInt = $disponible ? 1 : 0;

    // bindParam: vincula variables por referencia
    $stmt->bindParam(':titol', $titol, PDO::PARAM_STR);
    $stmt->bindParam(':cos', $cos, PDO::PARAM_STR);
    $stmt->bindParam(':preu', $preu, PDO::PARAM_STR); // PDO::PARAM_STR para decimales
    $stmt->bindParam(':imatge', $imatge, PDO::PARAM_STR);
    $stmt->bindParam(':disponible', $disponibleInt, PDO::PARAM_INT);
    $stmt->bindParam(':stock', $stock, PDO::PARAM_INT);

    $resultat = $stmt->execute();

    $lastId = $resultat ? (int)$connexio->lastInsertId() : false;

    Database::close($connexio);

    return $lastId;
}

// Elimina un artículo existente después de validar su identificador.
/**
 * Elimina el artículo indicado.
 *
 * @param int $id Identificador del registro.
 * @return bool true si se ejecutó el borrado.
 * @throws \Exception Si el artículo no existe.
 */
function deleteArticleById(int $id): bool
{
    // Rechaza identificadores vacíos o que no correspondan a un artículo existente.
    if ($id <= 0 || !verifyId($id)) {
        throw new Exception('Article inexistent');
    }

    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // Prepara y ejecuta el borrado restringido al ID validado con bindValue.
    $stmt = $connexio->prepare('DELETE FROM articles WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $executat = $stmt->execute();

    // Si la consulta falla, informa del resultado sin continuar como éxito.
    // Otra petición podría haber borrado la joya después de comprobar el ID.
    // Por eso verificamos que el DELETE haya afectado exactamente a una fila.
    if (!$executat || $stmt->rowCount() !== 1) {
        Database::close($connexio);
        return false;
    }

    Database::close($connexio);

    return true;
}

// Comprueba en la base de datos si existe una fila con el identificador dado.
/**
 * Busca el ID en el catálogo.
 *
 * @param int $id Identificador del registro.
 * @return bool true si existe.
 */
function verifyId(int $id): bool
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // La consulta preparada busca únicamente el ID proporcionado.
    $stmt = $connexio->prepare(
        'SELECT id FROM articles WHERE id = :id'
    );
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    // fetchColumn devuelve false cuando la consulta no encuentra una fila.
    // SELECT devuelve solo el ID. fetchColumn permite saber si hubo una fila
    // sin construir un objeto Article ni cargar el resto de sus campos.
    $existeix = $stmt->fetchColumn() !== false;

    Database::close($connexio);

    return $existeix;
}

// Comprueba en la base de datos si existe una fila con el título dado.
/**
 * Busca el título en el catálogo.
 *
 * @param string $title Nombre de la joya, por ejemplo Anell.
 * @return bool true si ya existe.
 */
function verifyTitol(string $title): bool
{
    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    // La consulta preparada busca únicamente el título proporcionado.
    $stmt = $connexio->prepare(
        'SELECT id FROM articles WHERE titol = :titol'
    );
    $stmt->bindValue(':titol', $title, PDO::PARAM_STR);
    $stmt->execute();

    $existeix = $stmt->fetchColumn() !== false;

    Database::close($connexio);

    return $existeix;
}

// Actualiza el título y el contenido del artículo identificado por su ID.
/**
 * Actualiza los datos comerciales de una joya.
 *
 * @param int $id Identificador del registro.
 * @param string $title Nombre de la joya, por ejemplo Anell.
 * @param string $cos Descripción de la joya.
 * @param float $preu Precio unitario en euros, por ejemplo 49.90.
 * @param string $imatge Ruta de la foto principal.
 * @param int $stock Existencias en unidades.
 * @param bool $disponible Indicador de disponibilidad, 1 para disponible y 0 para oculta.
 * @return bool true si se ejecutó la actualización.
 * @throws \Exception Si el artículo no existe.
 */
function modifyArticle(int $id, string $title, string $cos, float $preu, string $imatge, int $stock = 0, bool $disponible = true): bool
{
    // Evita ejecutar la actualización si no existe el artículo solicitado.
    if (!verifyId($id)) {
        throw new Exception('Article inexistent');
    }

    $connexio = Database::getConnection();

    if ($connexio === null) {
        return false;
    }

    if (articlePhotoTaken($imatge, $id)) return false;

    // Prepara la actualización y utiliza bindParam para los valores.
    $stmt = $connexio->prepare(
        'UPDATE articles
         SET titol = :titol,
             cos = :cos,
             preu = :preu,
             imatge = :imatge,
             disponible = :disponible,
             stock = :stock
         WHERE id = :id'
    );

    $disponibleInt = $disponible ? 1 : 0;

    // bindParam para cada parámetro
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':titol', $title, PDO::PARAM_STR);
    $stmt->bindParam(':cos', $cos, PDO::PARAM_STR);
    $stmt->bindParam(':preu', $preu, PDO::PARAM_STR);
    $stmt->bindParam(':imatge', $imatge, PDO::PARAM_STR);
    $stmt->bindParam(':disponible', $disponibleInt, PDO::PARAM_INT);
    $stmt->bindParam(':stock', $stock, PDO::PARAM_INT);

    $resultat = $stmt->execute();

    Database::close($connexio);

    return $resultat;
}

// Recupera todos los artículos y los devuelve como una lista de objetos Article.
/**
 * Consulta el listado de artículos.
 *
 * @return array Colección de joyas.
 */
function getArticles(): array
{
    $connexio = Database::getConnection();
    $articles = [];

    // Solo consulta y transforma filas si se obtuvo una conexión válida.
    if ($connexio != null) {
        // Prepara la consulta que obtiene todas las filas de artículos.
        $stmt = $connexio->prepare('SELECT * FROM articles');

        // Ejecuta la consulta; no requiere parámetros porque no tiene filtros.
        $stmt->execute();

        // Recupera el conjunto de filas devueltas por la consulta.
        $resultats = $stmt->fetchAll();

        // Convierte cada fila asociativa en un objeto Article.
        foreach ($resultats as $fila) {
            array_push($articles, new Article(
                $fila['id'],
                $fila['titol'],
                $fila['cos'],
                $fila['preu'],
                $fila['imatge'],
                $fila['disponible'] ?? 1,
                $fila['stock'] ?? 0
            ));
        }
    }

    Database::close($connexio);

    return $articles;
}

// Obtiene el total de artículos (COUNT)
/**
 * Cuenta las joyas del catálogo.
 *
 * @return int Total de artículos.
 */
function getTotalArticles(): int
{
    $connexio = Database::getConnection();
    $total = 0;

    if ($connexio != null) {
        // Prepara la consulta para contar los registros
        $stmt = $connexio->prepare('SELECT COUNT(*) FROM articles');
        $stmt->execute();

        // fetchColumn() obtiene directamente el valor numérico de la primera columna
        $total = (int) $stmt->fetchColumn();
    }

    Database::close($connexio);

    return $total;
}

// Recupera artículos paginados con LIMIT y OFFSET usando bindValue
/**
 * Recupera un bloque de artículos desde la posición indicada.
 *
 * @param int $limite Máximo de registros.
 * @param int $offset Filas que se omiten, por ejemplo 6 para la segunda página de seis.
 * @return array Artículos de esa página.
 */
function getArticlesPaginados(int $limite, int $offset): array
{
    $db = Database::getConnection();

    if ($db === null) {
        return [];
    }

    $stmt = $db->prepare("SELECT * FROM articles ORDER BY id DESC LIMIT :limite OFFSET :offset");

    // bindValue para LIMIT y OFFSET (enteros)
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $resultats = $stmt->fetchAll();

    $articles = [];
    foreach ($resultats as $fila) {
        $articles[] = new Article(
            $fila['id'],
            $fila['titol'],
            $fila['cos'],
            $fila['preu'],
            $fila['imatge'],
            $fila['disponible'] ?? 1,
            $fila['stock'] ?? 0
        );
    }

    Database::close($db);

    return $articles;
}

/**
 * Limita el ORDER BY a columnas conocidas porque PDO solo parametriza valores.
 *
 * @param string $sort Columna solicitada por el catálogo o la API.
 * @param string $order Sentido solicitado.
 * @return array Par de columna permitida y sentido ASC o DESC.
 */
function articleOrdering(string $sort, string $order): array
{
    $allowedSort = ['id', 'titol', 'preu'];
    $sort = in_array($sort, $allowedSort) ? $sort : 'id';
    $order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';
    return [$sort, $order];
}
