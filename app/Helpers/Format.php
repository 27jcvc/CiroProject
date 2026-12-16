<?php
// Agrupa las conversiones de presentación. Un valor preparado para leerse en pantalla puede incluir separadores o símbolos que no forman parte del dato original.
namespace App\Helpers;

/** Formatos compartidos por las plantillas. El escape HTML corresponde al lugar de salida. */
final class Format
{
    /** Traduce solo coincidencias completas antes del escape HTML, sin alterar los datos guardados. */
    public static function catalogText(string $text): string
    {
        static $translations;
        $translations ??= require __DIR__ . '/../../config/catalog_ca.php';
        return $translations[$text] ?? $text;
    }

    /**
     * Formatea un importe para mostrarlo en la tienda.
     *
     * @param float|int|string|null $amount Importe en euros, por ejemplo 49.90.
     * @return string Precio listo para imprimir.
     */
    public static function price(float|int|string|null $amount): string
    {
        // El redondeo y los separadores se aplican al presentar el precio. El resultado es texto y no
        // sirve para sumar importes.
        return number_format((float) $amount, 2, ',', '.') . ' €';
    }

    /**
     * El avatar usa la primera letra del nombre y la del último apellido.
     * Si solo hay una palabra, toma sus dos primeras letras.
     *
     * @param string $name Nombre completo, por ejemplo Ana Puig.
     * @return string Por ejemplo, «AP» para Ana Puig y «AN» para Ana.
     */
    public static function initials(string $name): string
    {
        $name = trim($name) ?: 'Usuari';
        $parts = preg_split('/\s+/u', $name) ?: [$name];
        // Con varias palabras usamos la primera y la última inicial. Con una sola usamos dos letras.
        // Las funciones mb_ conservan tildes como la de Álvaro.
        return mb_strtoupper(count($parts) > 1
            ? mb_substr($parts[0], 0, 1) . mb_substr(end($parts), 0, 1)
            : mb_substr($name, 0, 2));
    }

    /**
     * La tabla y la cuadrícula deben mostrar el mismo precio y la misma categoría para cada joya.
     *
     * @param array $product Fila de la consulta administrativa.
     * @return array ID, textos escapados, precio, foto, disponibilidad, unidades y categoría.
     */
    public static function adminProduct(array $product): array
    {
        $id = (int)($product['id'] ?? 0);
        $name = htmlspecialchars(self::catalogText($product['titol'] ?? ''));
        $description = htmlspecialchars(self::catalogText($product['cos'] ?? ''));
        $price = \App\Helpers\Format::price(($product['preu'] ?? 0));
        $image = htmlspecialchars($product['imatge'] ?? '');
        $available = !empty($product['disponible']);
        $stock = (int)($product['stock'] ?? 0);
        $category = 'Joia';
        // Buscamos la categoría en nombre y descripción sin distinguir mayúsculas ASCII. Usamos !==
        // false porque una coincidencia al inicio vale 0.
        if (stripos($description, 'anillo') !== false || stripos($name, 'anillo') !== false) $category = 'Anells';
        elseif (stripos($description, 'collar') !== false || stripos($name, 'collar') !== false) $category = 'Collarets';
        elseif (stripos($description, 'pendiente') !== false || stripos($name, 'pendiente') !== false) $category = 'Arracades';
        elseif (stripos($description, 'pulsera') !== false || stripos($name, 'pulsera') !== false) $category = 'Polseres';
        elseif (stripos($description, 'reloj') !== false || stripos($name, 'reloj') !== false) $category = 'Rellotges';
        return [$id, $name, $description, $price, $image, $available, $stock, $category];
    }

    /**
     * Las vistas antiguas conservan los dos primeros bytes del nombre.
     * El panel actual calcula las iniciales con Format::initials().
     *
     * @param array $viewer Datos del visitante con name opcional.
     * @return array Nombre escapado y prefijo en mayúsculas.
     */
    public static function legacyViewer(array $viewer): array
    {
        return [htmlspecialchars($viewer['name'] ?? 'Usuari'), strtoupper(substr($viewer['name'] ?? 'U', 0, 2))];
    }
}
