<?php
// Reglas de la cesta. add suma unidades a las existentes y setQuantity fija la cantidad final.
// Por ejemplo, si hay dos unidades, añadir tres deja cinco y fijar tres deja tres.
namespace App\Services;

// El catálogo público filtra las joyas por disponibilidad.
require_once __DIR__ . '/../../model/CatalogModel.php';

/** Carrito de sesión compartido por la tienda, los favoritos y el panel. */
final class Cart
{
    /**
     * Las sesiones anteriores guardaban solo un entero por artículo.
     *
     * @param mixed $line Cantidad o línea con unidades, por ejemplo ['quantity' => 2].
     * @return int Cantidad como entero.
     */
    public static function quantity(mixed $line): int
    {
        // La sesión puede contener una cantidad directa o una línea con el campo quantity. Aquí se
        // unifican ambos formatos.
        return (int) (is_array($line) ? ($line['quantity'] ?? 0) : $line);
    }

    /**
     * Suma las cantidades de todas las líneas.
     *
     * @param array $cart Líneas por ID de joya, por ejemplo [12 => ['quantity' => 2]].
     * @return int Total de unidades.
     */
    public static function count(array $cart): int
    {
        return array_sum(array_map([self::class, 'quantity'], $cart));
    }

    /**
     * El cajón usa la última ficha guardada. El resumen del panel consulta los precios actuales.
     *
     * @param array $cart Líneas por ID de joya, por ejemplo [12 => ['quantity' => 2]].
     * @return float Suma de los importes de las líneas.
     */
    public static function total(array $cart): float
    {
        $total = 0.0;
        foreach ($cart as $line) {
            $total += (float) ($line['preu'] ?? 0) * self::quantity($line);
        }
        return round($total, 2);
    }

    /**
     * Incrementa las unidades del artículo en el carrito.
     *
     * @param int $articleId ID de la joya.
     * @param int $amount Unidades de la joya, por ejemplo 2.
     * @return void
     * @throws \DomainException Si no se puede añadir la cantidad solicitada.
     */
    public static function add(int $articleId, int $amount = 1): void
    {
        if ($amount < 1) throw new \DomainException('Quantitat no vàlida', 400);
        $current = self::quantity($_SESSION['cart'][$articleId] ?? 0);
        self::setQuantity($articleId, $current + $amount);
    }

    /**
     * Una cantidad cero permite quitar incluso una joya que ya no se vende.
     *
     * @param int $articleId ID de la joya.
     * @param int $amount Unidades de la joya, por ejemplo 2.
     * @return void
     * @throws \DomainException Si la cantidad, el artículo o las existencias no lo permiten.
     */
    public static function setQuantity(int $articleId, int $amount): void
    {
        if ($amount < 0) throw new \DomainException('Quantitat no vàlida', 400);
        if ($amount === 0) {
            unset($_SESSION['cart'][$articleId]);
            return;
        }

        $article = getArticleByIdApi($articleId);
        if (!$article) throw new \DomainException('Article no trobat', 404);
        if ($amount > $article['stock']) throw new \DomainException('Estoc insuficient', 409);
        $_SESSION['cart'][$articleId] = [
            'id' => $articleId,
            'titol' => $article['titol'],
            'preu' => $article['preu'],
            'imatge' => $article['imatge'],
            'quantity' => $amount,
        ];
    }
}
