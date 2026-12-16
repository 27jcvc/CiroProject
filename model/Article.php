<?php
// Representa una joya en memoria. ArticleModel.php contiene las operaciones que consultan o modifican los registros de la tabla articles.
/** Datos de una joya para la tarjeta del catálogo. No abre conexiones ni genera HTML. */
class Article
{
    private $id;
    private $title;
    private $cos;
    private $preu;
    private $imatge;
    private $disponible;
    private $stock;

    /**
     * Inicializa el artículo con los datos de la joya.
     *
     * @param int|string $id Identificador del registro.
     * @param string $title Nombre de la joya, por ejemplo Anell.
     * @param string $cos Descripción de la joya.
     * @param float|string $preu Precio unitario en euros, por ejemplo 49.90.
     * @param string|null $imatge Ruta de la foto principal.
     * @param int|bool $disponible Indicador de disponibilidad, 1 para disponible y 0 para oculta.
     * @param int|string $stock Existencias en unidades.
     */
    public function __construct($id, $title, $cos, $preu, $imatge, $disponible = 1, $stock = 0)
    {
        // El constructor reúne los datos de una fila para que la plantilla acceda a ellos mediante métodos
        // del artículo.
        $this->id = $id;
        $this->title = $title;
        $this->cos = $cos;
        $this->preu = $preu;
        $this->imatge = $imatge;
        $this->disponible = (bool) $disponible;
        $this->stock = (int) $stock;
    }

    /**
     * Lee el identificador de la joya.
     *
     * @return string ID en formato de texto.
     */
    public function id(): string
    {
        return $this->id;
    }

    /**
     * Lee el nombre de la joya.
     *
     * @return string Título del artículo.
     */
    public function title(): string
    {
        return $this->title;
    }

    /**
     * Lee el texto de la ficha.
     *
     * @return string Descripción de la joya.
     */
    public function cos(): string
    {
        return $this->cos;
    }

    /**
     * Consulta el precio unitario.
     *
     * @return float Importe en euros.
     */
    public function preu(): float
    {
        return (float) $this->preu;
    }

    /**
     * Consulta la fotografía del artículo.
     *
     * @return string|null Ruta de la imagen o null.
     */
    public function imatge(): ?string
    {
        return $this->imatge;
    }

    /**
     * La visibilidad de una joya es independiente de las unidades que quedan.
     *
     * @return bool true si la joya está disponible.
     */
    public function disponible(): bool
    {
        return $this->disponible;
    }

    /**
     * Consulta las existencias de la joya.
     *
     * @return int Número de unidades.
     */
    public function stock(): int
    {
        return $this->stock;
    }
}
