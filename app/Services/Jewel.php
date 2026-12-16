<?php

namespace App\Services;

/** Reglas de catálogo y edición compartidas entre tienda y administración. */
final class Jewel
{
    /**
     * Algunas joyas antiguas solo tienen título. Si la ficha ya tiene categoría,
     * se respeta aunque el nombre de la joya sugiera otra.
     *
     * @param array $product Ficha de la joya con sus datos de catálogo.
     * @return string Etiqueta en catalán.
     */
    public static function category(array $product): string
    {
        $pageTitle = $product['titol'];
        $category = match (true) {
            (bool) preg_match('/anell|anillo|sortija/iu', $pageTitle) => 'Anells',
            (bool) preg_match('/pulsera|polsera|braçalet|brazalete/iu', $pageTitle) => 'Polseres',
            (bool) preg_match('/pendient|pendent|arracada/iu', $pageTitle) => 'Pendents',
            (bool) preg_match('/collar|penjoll|colgante/iu', $pageTitle) => 'Collarets',
            default => 'Joies',
        };
        return ['anells'=>'Anells','pendents'=>'Pendents','collarets'=>'Collarets','polseres'=>'Polseres','altres'=>'Joies'][$product['categoria'] ?? ''] ?? $category;
    }

    /**
     * La portada se guarda en imatge y el resto de fotos en galeria.
     * La tienda y el editor necesitan una sola lista con la portada al principio.
     *
     * @param array $product Ficha de la joya con sus datos de catálogo.
     * @return array Rutas en orden de presentación.
     */
    public static function gallery(array $product): array
    {
        $gallery = json_decode($product['galeria'] ?? '[]', true) ?: [];
        if ($product['imatge']) array_unshift($gallery, $product['imatge']);
        return $gallery;
    }

    /**
     * Busca recomendaciones entre las primeras 24 joyas del catálogo.
     * Puede haber menos de cuatro si faltan fotos o aparece la propia joya.
     *
     * @param int $id Joya que se debe excluir.
     * @return array Fichas en orden de catálogo.
     */
    public static function related(int $id): array
    {
        $related = [];
        foreach (getArticlesFiltered(24, 0) as $item) {
            if ($item['id'] == $id || !$item['imatge']) continue;
            $related[] = $item;
            if (count($related) === 4) break;
        }
        return $related;
    }

    /**
     * Prepara los datos del formulario antes de guardar la joya.
     * Si hay errores, el editor recupera los campos que ya se habían rellenado.
     *
     * @param array $input Campos del formulario de administración.
     * @param array $product Ficha de la joya con sus datos de catálogo.
     * @param int $productId Cero para una nueva joya.
     * @param array $categories Categorías admitidas por clave.
     * @param array $sizes Diámetros permitidos.
     * @return array Par de ficha normalizada y mensajes de error.
     */
    public static function edit(array $input, array $product, int $productId, array $categories, array $sizes): array
    {
        $errors = [];
        $product['titol'] = trim($input['titol'] ?? '');
        $product['cos'] = trim($input['cos'] ?? '');
        foreach (['material', 'pedra'] as $field) {
            $product[$field] = trim($input[$field] ?? $product[$field] ?? '');
            if (mb_strlen($product[$field]) > 120) $errors[] = 'Els camps de material i pedra admeten fins a 120 caràcters cadascun.';
        }
        $category = $input['categoria'] ?? '';
        if ((!$productId || $category !== '') && !isset($categories[$category])) $errors[] = 'Categoria no vàlida.';
        $product['categoria'] = $category;
        // Conservamos solo las medidas del catálogo oficial, en su orden original.
        // Si la joya deja de ser un anillo, vaciamos las medidas anteriores.
        // Poner primero las tallas de referencia conserva su orden al guardar los diámetros y descarta
        // opciones desconocidas.
        $product['diametres'] = $category === 'anells' ? implode(',', array_intersect($sizes, (array) ($input['diametres'] ?? []))) : '';
        // Cero unidades es un valor válido. La comparación estricta con false
        // distingue una joya agotada de una cantidad que no es un número entero.
        $stock = filter_var($input['stock'] ?? $product['stock'], FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0 || $stock > 2147483647) $errors[] = 'Estoc no vàlid.';
        else $product['stock'] = $stock;
        $price = filter_var($input['preu'] ?? '', FILTER_VALIDATE_FLOAT);
        if ($product['titol'] === '' || $product['cos'] === '') {
            $errors[] = 'Títol i descripció són obligatoris.';
        }
        // DECIMAL(10,2) reserva dos de sus diez dígitos para los céntimos.
        if ($price === false || $price < 0 || $price > 99999999.99 || !is_finite($price)) {
            $errors[] = 'Preu no vàlid.';
        } else {
            $product['preu'] = $price;
        }
        return [$product, $errors];
    }
}
