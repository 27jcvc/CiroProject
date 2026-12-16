<?php
// Centraliza las respuestas de error de la web. El código HTTP indica al navegador qué ocurrió y la vista lo explica al visitante.
// Responde con una página completa y termina la petición para evitar que se renderice otra vista.

/**
 * Muestra la página de error correspondiente.
 *
 * @param int $status Código HTTP del error, por ejemplo 404.
 * @return never Termina la petición.
 */
function renderSiteError(int $status): never
{
    // El navegador recibe la plantilla incluso en un error. El estado HTTP permite a los clientes
    // distinguir un 404 de una página correcta.
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    [$pageTitle, $description] = match ($status) {
        403 => ['Accés no permès', 'La sessió ha caducat o no tens permís per accedir a aquesta pàgina.'],
        404 => ['Pàgina no trobada', 'Sembla que aquesta joia s’ha perdut pel camí. La pàgina que busques no existeix o s’ha mogut.'],
        503 => ['Servei no disponible', 'Ara mateix no podem processar la teva sol·licitud. Torna-ho a provar més tard.'],
        default => ['Error del servidor', 'No hem pogut carregar la pàgina. Torna-ho a provar d’aquí a uns instants.'],
    };
    \App\Helpers\View::render('public/error', compact(
        'status', 'pageTitle', 'description'
    ));
    exit;
}
