<?php
// La creación y edición comparten validaciones. Si la escritura falla solo se retiran los archivos creados en esta petición.
// Carga las consultas para las fichas de joyas, incluidas las ocultas. require_once evita repetir la
// carga.
require_once __DIR__ . '/../../../model/AdminProductsModel.php';
// Operaciones sobre una joya por su ID.
require_once __DIR__ . '/../../../model/ArticleModel.php';

/** Coordina el listado, la edición y la baja de joyas. */
final class ProductsController
{
    private const LIST_URL = 'index.php?action=admin&admin_page=products';

    /**
     * Gestiona el listado, la ficha, el formulario y la confirmación de borrado de joyas.
     * Atiende el listado, la ficha, el formulario y la confirmación de borrado.
     * AdminController comprueba el rol antes de entrar en este método.
     * Una visita GET muestra la pantalla. Los cambios se envían por POST con
     * el token de sessió. Tras guardar se redirige al listado para que recargar
     * la página no vuelva a enviar el formulario.
     *
     * @return void
     */
    public function index(): void
    {
        $action = $_GET['admin_action'] ?? 'list';
        $csrfToken = $_SESSION['csrf_token'] ?? '';
        $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
        // El rol permite gestionar joyas. El token CSRF comprueba que el formulario
        // lleva el valor de esta sesión. Dos cadenas vacías nunca deben contar como coincidencia.
        // La comparación del token CSRF evita revelar por el tiempo de respuesta cuántos caracteres
        // coinciden.
        if ($isPost && ($csrfToken === '' || !hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? '')))) {
            renderSiteError(403);
        }

        // Al editar partimos de la ficha actual para conservar fotos y campos omitidos.
        // Al abrir una ficha el ID viaja en la URL. Al guardar o borrar, viaja en el formulario.
        $productId = (int) ($isPost ? ($_POST['id'] ?? 0) : ($_GET['id'] ?? 0));
        $product = ['titol' => '', 'cos' => '', 'preu' => 0, 'imatge' => '', 'stock' => 0, 'disponible' => true];
        if (in_array($action, ['view', 'edit', 'update', 'delete'], true)) {
            $product = adminProductById($productId);
            if (!$product) renderSiteError(404);
        } else {
            $productId = 0;
        }

        // Carga la función que combina las imágenes conservadas con las nuevas antes de guardar una joya.
        require_once __DIR__ . '/../../Services/JewelPhotos.php';
        $categories = ['anells'=>'Anells','collarets'=>'Collarets','pendents'=>'Arracades','polseres'=>'Polseres','altres'=>'Altres'];
        // Recoge la lista de diámetros permitidos para que el formulario y la validación usen las mismas
        // medidas.
        $sizes = require __DIR__ . '/../../../config/ring_sizes.php';
        // La base de datos separa la portada de las fotos adicionales.
        // El editor trabaja con una sola lista y reserva la posición cero para la portada.
        $gallery = \App\Services\Jewel::gallery($product);
        $errors = [];
        if ($isPost && in_array($action, ['store', 'update'], true)) {
            // El editor muestra la traducción. Al guardar otros campos, conserva el texto original.
            $originalProduct = $product;
            [$product, $errors] = \App\Services\Jewel::edit($_POST, $product, $productId, $categories, $sizes);
            // Solo redirigimos después de guardar. Si hay errores, la vista recibe los valores introducidos y puede mostrarlos de nuevo.
            if (!$errors) {
                $created = [];
                try {
                    $photos = jewelPhotos($gallery, (array) ($_POST['keep'] ?? []), $_FILES['photos'] ?? [],
                        trim($_POST['imatge'] ?? ''), $productId, $created);
                    $toSave = $product;
                    foreach (['titol', 'cos'] as $field) {
                        if ($productId && $product[$field] === \App\Helpers\Format::catalogText($originalProduct[$field] ?? '')) {
                            $toSave[$field] = $originalProduct[$field];
                        }
                    }
                    saveAdminJewel($productId, $toSave, $photos);
                    $_SESSION['jewel_notice'] = $productId ? 'Joia actualitzada' : 'Joia creada';
                    header('Location: ' . self::LIST_URL, true, 303);
                    return;
                } catch (Throwable $e) {
                    // Si falla la escritura en la base de datos, retiramos solo los
                    // archivos de este intento. Las fotos que ya existían se conservan.
                    foreach ($created as $path) unlink($path);
                    if ($e instanceof DomainException) $errors[] = $e->getMessage();
                    elseif ($e instanceof PDOException && ($e->errorInfo[1] ?? 0) === 1062) $errors[] = 'Ja hi ha una joia amb aquest nom.';
                    else {
                        error_log($e->getMessage());
                        $errors[] = 'No s’ha pogut desar la joia.';
                    }
                }
            }
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $view = in_array($_GET['view'] ?? '', ['table', 'compact'], true) ? $_GET['view'] : 'grid';
        $search = trim($_GET['search'] ?? '');
        // Reconstruimos el enlace de vuelta con la página, la presentación y la búsqueda.
        // http_build_query codifica caracteres como & para que sigan formando parte del texto.
        // compact reúne las variables en un array y http_build_query lo convierte en parámetros como
        // page=2&view=grid.
        $listUrl = self::LIST_URL . '&' . http_build_query(compact('page', 'view', 'search'));

        // La visita por GET muestra la confirmación. Solo el envío posterior elimina la joya.
        if ($action === 'delete' && $isPost) {
            try {
                $_SESSION['jewel_notice'] = deleteArticleById($productId) ? 'Joia eliminada' : 'No s’ha pogut eliminar la joia.';
            } catch (Throwable $e) {
                $_SESSION['jewel_notice'] = 'No s’ha pogut eliminar la joia. Comprova si té comandes associades.';
                error_log('Error eliminant article: ' . $e->getMessage());
            }
            header('Location: ' . $listUrl, true, 303);
            return;
        }

        // El aviso sobrevive a la redirección y se consume una sola vez.
        $jewelNotice = $_SESSION['jewel_notice'] ?? null;
        unset($_SESSION['jewel_notice']);
        $imageUrl = is_string($_POST['imatge'] ?? null) ? $_POST['imatge'] : '';
        if (!$isPost && $action === 'edit') {
            foreach (['titol', 'cos'] as $field) {
                $product[$field] = \App\Helpers\Format::catalogText($product[$field] ?? '');
            }
        }
        $context = compact('product', 'productId', 'jewelNotice', 'listUrl', 'categories', 'gallery');
        switch ($action) {
            case 'create':
            case 'edit':
            case 'store':
            case 'update':
                \App\Helpers\View::render('admin/AdminProductsNew', $context + compact('errors', 'sizes', 'imageUrl'));
                break;
            case 'view':
                \App\Helpers\View::render('admin/AdminProductsDetail', $context);
                break;
            case 'delete':
                // El listado reutiliza $product en el bucle. Conservamos el objetivo por separado.
                $context['deleteTarget'] = $product;
                $context['cancelUrl'] = ($_GET['from'] ?? '') === 'detail'
                    ? $listUrl . '&admin_action=view&id=' . $productId : $listUrl;
                // Continúa para mostrar el catálogo bajo el diálogo.
            default:
                $perPage = 20;
                [$products, $total] = listAdminProducts($page, $perPage, $search);
                $totalPages = pageCount($total, $perPage);
                // Al borrar la última joya de una página, mostramos la última página que aún existe.
                if ($page > $totalPages) {
                    $page = $totalPages;
                    [$products, $total] = listAdminProducts($page, $perPage, $search);
                }
                \App\Helpers\View::render('admin/AdminProducts', $context + compact('page', 'view', 'search', 'products', 'total', 'totalPages'));
        }
    }
}
