<?php
// Operaciones de la API REST sobre artículos. Para seguir una petición empieza por ApiController y después localiza aquí el método HTTP correspondiente.
// Los cambios de catálogo requieren el rol de administración validado por la API.
// Carga las consultas para los artículos expuestos por la API.
require_once __DIR__ . '/../../../model/ApiArticleModel.php';
// El catálogo público filtra las joyas por disponibilidad.
require_once __DIR__ . '/../../../model/CatalogModel.php';

// ARTICLES
// Los anclajes delimitan la ruta completa para que una petición con ID no entre en el listado. La
// última barra es opcional.
if (preg_match('~^/articles/?$~', $path)) {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(50, max(1, (int)($_GET['limit'] ?? 12)));
            $offset = ($page - 1) * $limit;
            $search = $_GET['search'] ?? '';
            $sort = $_GET['sort'] ?? 'id';
            $order = strtoupper($_GET['order'] ?? 'DESC');

            $articles = getArticlesApi($limit, $offset, $search, $sort, $order);
            $total = getTotalArticlesApi($search);

            apiSuccess([
                'articles' => $articles,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => pageCount($total, $limit, 0)
                ]
            ]);
            break;

        case 'POST':
            requireAdmin();
            $input = apiRequestBody();
            $data = validateArticleInput($input);
            $id = addArticle($data['titol'], $data['cos'], $data['preu'], $data['imatge']);
            if ($id) {
                apiSuccess(['id' => $id], 'Article creat', 201);
            }
            apiError('Error creant article', 500);
            break;

        default:
            apiError('Mètode no permès', 405);
    }
}

elseif (preg_match('~^/articles/(\d+)/?$~', $path, $matches)) {
    $id = (int)$matches[1];

    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            $article = getArticleByIdApi($id);
            if ($article) {
                apiSuccess($article);
            }
            apiError('Article no trobat', 404);
            break;

        case 'PUT':
            requireAdmin();
            $input = apiRequestBody();
            $data = validateArticleInput($input);
            $data['id'] = $id;
            if (modifyArticleApi($data)) {
                apiSuccess(null, 'Article actualitzat');
            }
            apiError('Error actualitzant o article no trobat', 404);
            break;

        case 'DELETE':
            requireAdmin();
            // Si el artículo no existe, la API debe responder con un 404.
            if (!verifyId($id)) {
                apiError('Article no trobat', 404);
            }
            if (deleteArticleById($id)) {
                apiSuccess(null, 'Article eliminat');
            }
            apiError('No s\'ha pogut eliminar l\'article', 500);
            break;

        default:
            apiError('Mètode no permès', 405);
    }
}

apiError('Ruta no trobada', 404);

/**
 * Valida y normaliza los campos de la joya.
 *
 * @param array $data Campos de entrada como titol, cos, preu e imatge.
 * @return array Campos titol, cos, preu e imatge.
 */
function validateArticleInput(array $data): array {
    $titol = trim($data['titol'] ?? '');
    $cos = trim($data['cos'] ?? '');
    $preu = filter_var($data['preu'] ?? 0, FILTER_VALIDATE_FLOAT);
    $imatge = trim($data['imatge'] ?? '');

    if ($titol === '' || $cos === '') {
        apiError('Títol i descripció són obligatoris', 400);
    }

    if ($preu === false || $preu < 0) {
        $preu = 0;
    }

    return [
        'titol' => $titol,
        'cos' => $cos,
        'preu' => $preu,
        'imatge' => $imatge
    ];
}
