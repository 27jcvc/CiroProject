<?php
// Prepara la lista de imágenes al crear o editar una joya. El orden importa porque la primera imagen será la portada.
// El controlador conserva la lista de archivos recién creados para poder retirarlos si falla el guardado.
// Carga las consultas para las imágenes que ya pertenecen a otras joyas.
require_once __DIR__ . '/../../model/ArticlePhotosModel.php';
// Solo conserva referencias ya guardadas para esta joya. El navegador envía sus índices.
/**
 * Reúne las fotos que se conservan y las nuevas para guardar la ficha.
 * que el controlador las consulte incluso si se interrumpe la subida.
 * @throws DomainException Si la selección incumple las reglas de las imágenes.
 *
 * @param array $existing Fotos actuales, por ejemplo ['anell.jpg'].
 * @param array $keep Selección de fotos que se conservarán.
 * @param array $files Archivos de la subida con campos de $_FILES como name y tmp_name.
 * @param string $url Dirección de la imagen.
 * @param int $id Identificador del registro.
 * @param array $created Rutas creadas durante la operación, por referencia para poder limpiarlas.
 * @return array Lista resultante de fotos.
 */
function jewelPhotos(array $existing, array $keep, array $files, string $url, int $id, array &$created): array
{
    $photos = [];
    foreach ($existing as $index => $path) {
        if (in_array((string) $index, $keep, true)) $photos[] = $path;
    }
    if ($url !== '') {
        if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(parse_url($url, PHP_URL_SCHEME), ['http','https'], true) || strlen($url) > 500) {
            throw new DomainException('Introdueix un URL d’imatge vàlid.');
        }
        array_unshift($photos, $url);
    }
    $pending = [];
    foreach ($files['error'] ?? [] as $i => $error) {
        if ($error === UPLOAD_ERR_NO_FILE) continue;
        $tmp = $files['tmp_name'][$i];
        // PHP comprueba que la ruta temporal corresponde a una subida HTTP de esta petición antes de
        // procesar la foto.
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || filesize($tmp) > 5 * 1024 * 1024) {
            throw new DomainException('Cada imatge pot ocupar com a màxim 5 MB.');
        }
        $info = @getimagesize($tmp);
        $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'][$info[2] ?? 0] ?? null;
        if (!$ext) throw new DomainException('Només s’admeten imatges PNG o JPG.');
        // El nombre se calcula con el contenido del archivo. Renombrar una foto
        // en el ordenador no cambia su huella SHA-256 al volver a subirla.
        $path = 'public/images/jewels/' . hash_file('sha256', $tmp) . '.' . $ext;
        $photos[] = $path;
        $pending[$path] = $tmp;
    }
    if (count($photos) > 6) throw new DomainException('Pots desar fins a sis imatges.');
    $keys = array_map('articlePhotoKey', $photos);
    if (count(array_unique($keys)) !== count($keys)) throw new DomainException('Hi ha imatges repetides.');
    foreach ($photos as $path) {
        if (!in_array($path, $existing, true) && articlePhotoTaken($path, $id)) {
            throw new DomainException('La foto ja pertany a una altra joia.');
        }
    }
    foreach ($pending as $path => $tmp) {
        $target = dirname(__DIR__, 2) . '/' . $path;
        if (is_file($target)) continue;
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true)) throw new RuntimeException('Directori d’imatges no disponible');
        if (!move_uploaded_file($tmp, $target)) throw new RuntimeException('No s’ha pogut desar la imatge');
        $created[] = $target;
    }
    return $photos;
}
